<?php

namespace App\Services;

use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\LoyaltyTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(private OrderService $orderService) {}

    public function ensureInvoice(Order $order): Invoice
    {
        $invoice = Invoice::where('order_id', $order->id)->first();
        if (!$invoice) {
            $prefix = (string) SettingService::get('invoice_prefix', 'INV', $order->branch_id);
            $invoice = Invoice::create([
                'order_id' => $order->id,
                'branch_id' => $order->branch_id,
                'invoice_number' => SettingService::generateSequence('invoices', 'invoice_number', $prefix),
                'customer_id' => $order->customer_id,
                'invoice_date' => today(),
                'subtotal' => $order->subtotal,
                'discount_total' => (float) $order->item_discount_total + (float) $order->order_discount_amount,
                'tax_amount' => $order->tax_amount,
                'service_charge_amount' => $order->service_charge_amount,
                'delivery_charge' => $order->delivery_charge,
                'grand_total' => $order->grand_total,
                'paid_amount' => $order->paid_amount,
                'balance_due' => $order->balance_due,
                'status' => $order->balance_due <= 0 && $order->grand_total > 0 ? 'paid' : ($order->paid_amount > 0 ? 'partial' : 'issued'),
                'created_by' => Auth::id(),
            ]);
        } else {
            $invoice->update([
                'subtotal' => $order->subtotal,
                'discount_total' => (float) $order->item_discount_total + (float) $order->order_discount_amount,
                'tax_amount' => $order->tax_amount,
                'service_charge_amount' => $order->service_charge_amount,
                'delivery_charge' => $order->delivery_charge,
                'grand_total' => $order->grand_total,
                'paid_amount' => $order->paid_amount,
                'balance_due' => $order->balance_due,
                'status' => $order->payment_status === 'refunded' ? 'refunded' : ($order->balance_due <= 0 && $order->grand_total > 0 ? 'paid' : ($order->paid_amount > 0 ? 'partial' : 'issued')),
            ]);
        }

        return $invoice;
    }

    public function recordPayments(Order $order, array $payments, ?string $idempotencyKey = null, bool $completeOrderIfPaid = true): array
    {
        if ($idempotencyKey && Payment::where('idempotency_key', 'like', $idempotencyKey . '%')->exists()) {
            return Payment::where('idempotency_key', 'like', $idempotencyKey . '%')->get()->all();
        }

        return DB::transaction(function () use ($order, $payments, $idempotencyKey, $completeOrderIfPaid) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'cancelled') {
                throw new \RuntimeException('Cannot record payment for a cancelled order.');
            }

            $this->orderService->recalculateTotals($locked);
            $locked->refresh();

            $invoice = $this->ensureInvoice($locked);
            $openShift = CashierShift::where('branch_id', $locked->branch_id)
                ->where('user_id', Auth::id())
                ->where('status', 'open')
                ->latest('id')
                ->first();

            $remainingDue = (float) $locked->balance_due;
            if ($remainingDue <= 0.001) {
                throw new \RuntimeException('This order is already fully paid.');
            }

            $created = [];
            foreach ($payments as $idx => $p) {
                $method = $p['method'] ?? 'cash';
                $rawAmount = round((float) ($p['amount'] ?? 0), 2);
                if ($rawAmount <= 0) {
                    continue;
                }

                $tendered = isset($p['tendered_amount']) && (float) $p['tendered_amount'] > 0
                    ? round((float) $p['tendered_amount'], 2)
                    : $rawAmount;

                $appliedAmount = min($rawAmount, $remainingDue);
                if ($appliedAmount <= 0) {
                    break;
                }

                $change = $method === 'cash' ? max(0, round($tendered - $appliedAmount, 2)) : 0;
                $pKey = $idempotencyKey ? ($idempotencyKey . ':' . $idx) : null;

                $payment = Payment::create([
                    'order_id' => $locked->id,
                    'invoice_id' => $invoice->id,
                    'branch_id' => $locked->branch_id,
                    'cashier_shift_id' => $openShift?->id,
                    'payment_number' => SettingService::generateSequence('payments', 'payment_number', 'PAY'),
                    'method' => $method,
                    'amount' => $appliedAmount,
                    'tendered_amount' => $tendered,
                    'change_amount' => $change,
                    'reference_number' => $p['reference_number'] ?? null,
                    'status' => 'completed',
                    'paid_at' => now(),
                    'received_by' => Auth::id(),
                    'idempotency_key' => $pKey,
                    'notes' => $p['notes'] ?? null,
                ]);

                $remainingDue = max(0, round($remainingDue - $appliedAmount, 2));

                if ($openShift) {
                    $col = match ($method) {
                        'cash' => 'total_cash_sales',
                        'card' => 'total_card_sales',
                        'bank_transfer' => 'total_bank_sales',
                        'qr' => 'total_qr_sales',
                        default => null,
                    };
                    if ($col) {
                        $openShift->increment($col, $appliedAmount);
                    }
                    if ($method === 'cash') {
                        $openShift->increment('expected_cash', $appliedAmount);
                        CashMovement::create([
                            'cashier_shift_id' => $openShift->id,
                            'branch_id' => $locked->branch_id,
                            'user_id' => Auth::id(),
                            'type' => 'sale',
                            'amount' => $appliedAmount,
                            'reason' => "Payment {$payment->payment_number} for {$locked->order_number}",
                            'reference' => $payment->payment_number,
                        ]);
                    }
                }

                $created[] = $payment;
            }

            if (empty($created)) {
                throw new \RuntimeException('Enter a valid payment amount greater than zero.');
            }

            $this->orderService->recalculateTotals($locked);
            $locked->refresh();
            $this->ensureInvoice($locked);

            if ($locked->payment_status === 'paid') {
                $this->awardLoyaltyPoints($locked);
                if ($completeOrderIfPaid && in_array($locked->status, ['served', 'ready', 'pending', 'accepted', 'preparing'], true)) {
                    if ($locked->order_type === 'takeaway' || $completeOrderIfPaid) {
                        $this->orderService->updateStatus($locked, 'completed');
                    }
                }
            }

            $totalPaidNow = array_sum(array_map(fn ($x) => (float) $x->amount, $created));
            NotificationService::notify(
                'payment',
                "Payment Received: {$locked->order_number}",
                sprintf('%s received for %s (Balance: %s)', SettingService::money($totalPaidNow), $locked->order_number, SettingService::money($locked->balance_due)),
                route('orders.show', $locked),
                'success',
                $locked->branch_id
            );

            AuditLogService::log('payment_recorded', 'payments', "Recorded " . SettingService::money($totalPaidNow) . " on {$locked->order_number}", $locked, null, ['paid' => $totalPaidNow, 'balance_due' => $locked->balance_due]);

            return $created;
        });
    }

    public function processRefund(Order $order, float $amount, string $method, string $reason, bool $restock = false): Refund
    {
        return DB::transaction(function () use ($order, $amount, $method, $reason, $restock) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $alreadyRefunded = (float) $locked->refunds()->where('status', 'completed')->sum('amount');
            $totalPaid = (float) $locked->payments()->where('status', 'completed')->sum('amount');
            $refundable = max(0, round($totalPaid - $alreadyRefunded, 2));

            $amount = round($amount, 2);
            if ($amount <= 0 || $amount > $refundable) {
                throw new \RuntimeException("Refund amount cannot exceed refundable balance of " . SettingService::money($refundable));
            }

            $invoice = $this->ensureInvoice($locked);
            $refund = Refund::create([
                'order_id' => $locked->id,
                'invoice_id' => $invoice->id,
                'branch_id' => $locked->branch_id,
                'credit_note_number' => SettingService::generateSequence('refunds', 'credit_note_number', 'CN'),
                'amount' => $amount,
                'method' => $method,
                'reason' => $reason,
                'restock_items' => $restock,
                'status' => 'completed',
                'approved_by' => Auth::id(),
                'processed_by' => Auth::id(),
                'refunded_at' => now(),
            ]);

            $openShift = CashierShift::where('branch_id', $locked->branch_id)
                ->where('user_id', Auth::id())
                ->where('status', 'open')
                ->latest('id')
                ->first();
            if ($openShift) {
                $openShift->increment('total_refunds', $amount);
                if ($method === 'cash') {
                    $openShift->decrement('expected_cash', $amount);
                    CashMovement::create([
                        'cashier_shift_id' => $openShift->id,
                        'branch_id' => $locked->branch_id,
                        'user_id' => Auth::id(),
                        'type' => 'refund',
                        'amount' => $amount,
                        'reason' => "Refund {$refund->credit_note_number}: {$reason}",
                        'reference' => $refund->credit_note_number,
                    ]);
                }
            }

            if ($restock) {
                app(InventoryService::class)->reverseForOrder($locked, "Refund {$refund->credit_note_number}");
            }

            $this->orderService->recalculateTotals($locked);
            $this->ensureInvoice($locked->fresh());

            AuditLogService::log('refund_processed', 'payments', "Refund {$refund->credit_note_number} of " . SettingService::money($amount) . " for {$locked->order_number}", $refund, null, ['reason' => $reason, 'amount' => $amount]);

            return $refund;
        });
    }

    private function awardLoyaltyPoints(Order $order): void
    {
        if (!$order->customer_id) {
            return;
        }
        if (LoyaltyTransaction::where('order_id', $order->id)->where('type', 'earn')->exists()) {
            return;
        }

        $rate = (float) SettingService::get('loyalty_points_per_100', 1, $order->branch_id);
        $points = (int) floor(((float) $order->grand_total / 100) * $rate);
        if ($points <= 0) {
            return;
        }

        $customer = Customer::whereKey($order->customer_id)->lockForUpdate()->first();
        if (!$customer) {
            return;
        }

        $newBalance = (int) $customer->loyalty_points + $points;
        $level = match (true) {
            $newBalance >= 5000 => 'platinum',
            $newBalance >= 2000 => 'gold',
            $newBalance >= 500 => 'silver',
            default => 'bronze',
        };
        $customer->update(['loyalty_points' => $newBalance, 'membership_level' => $level]);

        LoyaltyTransaction::create([
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'type' => 'earn',
            'points' => $points,
            'balance_after' => $newBalance,
            'description' => "Earned from Order {$order->order_number}",
            'created_by' => Auth::id(),
        ]);
    }
}
