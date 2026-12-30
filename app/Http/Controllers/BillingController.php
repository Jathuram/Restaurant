<?php

namespace App\Http\Controllers;

use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\BranchContextService;
use App\Services\PaymentService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BillingController extends Controller
{
    public function __construct(private PaymentService $paymentService) {}

    public function invoices(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $invoices = Invoice::with(['order', 'customer', 'payments'])
            ->where('branch_id', $branchId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), fn ($q) => $q->where('invoice_number', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $payments = Payment::with(['order', 'receiver'])
            ->where('branch_id', $branchId)
            ->latest('paid_at')
            ->limit(25)
            ->get();

        return view('billing.invoices', compact('invoices', 'payments'));
    }

    public function refunds(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $refunds = Refund::with(['order', 'invoice', 'approver', 'processor'])
            ->where('branch_id', $branchId)
            ->latest('refunded_at')
            ->paginate(20);
        return view('billing.refunds', compact('refunds'));
    }

    public function recordPayment(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $data = $request->validate([
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', 'in:cash,card,bank_transfer,qr,other'],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.tendered_amount' => ['nullable', 'numeric', 'min:0'],
            'payments.*.reference_number' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'complete_order' => ['nullable', 'boolean'],
        ]);

        try {
            $this->paymentService->recordPayments(
                $order,
                $data['payments'],
                $data['idempotency_key'] ?? null,
                $request->boolean('complete_order', true)
            );
            return back()->with('success', 'Payment recorded successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function refund(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,card,bank_transfer,qr'],
            'reason' => ['required', 'string', 'max:300'],
            'restock_items' => ['nullable', 'boolean'],
        ]);
        try {
            $refund = $this->paymentService->processRefund(
                $order,
                (float) $data['amount'],
                $data['method'],
                $data['reason'],
                $request->boolean('restock_items')
            );
            return back()->with('success', "Refund issued. Credit Note: {$refund->credit_note_number}");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function shifts(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $registers = CashRegister::where('branch_id', $branchId)->where('is_active', true)->get();
        $openShift = CashierShift::with(['register', 'movements.user', 'payments'])
            ->where('branch_id', $branchId)
            ->where('user_id', Auth::id())
            ->where('status', 'open')
            ->latest('id')
            ->first();

        $shifts = CashierShift::with(['register', 'user'])
            ->where('branch_id', $branchId)
            ->latest('opened_at')
            ->paginate(20);

        return view('billing.shifts', compact('registers', 'openShift', 'shifts'));
    }

    public function openShift(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'cash_register_id' => ['required', 'exists:cash_registers,id'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
        ]);

        $existing = CashierShift::where('branch_id', $branchId)
            ->where('user_id', Auth::id())
            ->where('status', 'open')
            ->exists();
        if ($existing) {
            return back()->with('error', 'You already have an open shift.');
        }

        CashierShift::create([
            'branch_id' => $branchId,
            'cash_register_id' => $data['cash_register_id'],
            'user_id' => Auth::id(),
            'opened_at' => now(),
            'opening_balance' => $data['opening_balance'],
            'expected_cash' => $data['opening_balance'],
            'status' => 'open',
        ]);

        return back()->with('success', 'Cashier shift opened.');
    }

    public function cashMovement(Request $request, CashierShift $shift)
    {
        BranchContextService::assertCanAccess($shift->branch_id, $request->user());
        $data = $request->validate([
            'type' => ['required', 'in:cash_in,cash_out'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        CashMovement::create([
            'cashier_shift_id' => $shift->id,
            'branch_id' => $shift->branch_id,
            'user_id' => Auth::id(),
            'type' => $data['type'],
            'amount' => $data['amount'],
            'reason' => $data['reason'],
        ]);

        if ($data['type'] === 'cash_in') {
            $shift->increment('expected_cash', $data['amount']);
        } else {
            $shift->decrement('expected_cash', $data['amount']);
        }

        return back()->with('success', 'Cash drawer movement recorded.');
    }

    public function closeShift(Request $request, CashierShift $shift)
    {
        BranchContextService::assertCanAccess($shift->branch_id, $request->user());
        $data = $request->validate([
            'actual_cash' => ['required', 'numeric', 'min:0'],
            'closing_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $variance = round((float) $data['actual_cash'] - (float) $shift->expected_cash, 2);
        $shift->update([
            'actual_cash' => $data['actual_cash'],
            'variance' => $variance,
            'closed_at' => now(),
            'status' => 'closed',
            'closing_notes' => $data['closing_notes'] ?? null,
        ]);

        return redirect()->route('print.closing', $shift)->with('success', 'Shift closed successfully.');
    }

    // Print templates
    public function printReceipt(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $order->load(['items.modifiers', 'payments', 'invoice', 'table', 'cashier', 'waiter', 'branch', 'customer']);
        $this->paymentService->ensureInvoice($order);
        $order->load('invoice');
        $template = \App\Http\Controllers\PrintDesignerController::getTemplate('bill', $order->branch_id);
        $width = $request->query('width', $template['paper_width'] ?? '80') === '58' ? '58' : '80';
        return view('print.receipt', compact('order', 'width', 'template'));
    }

    public function printKot(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $order->load(['items.modifiers', 'table', 'waiter', 'customer', 'kitchenTickets', 'branch']);
        $template = \App\Http\Controllers\PrintDesignerController::getTemplate('kot', $order->branch_id);
        return view('print.kot', compact('order', 'template'));
    }

    public function printInvoice(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $order->load(['items.modifiers', 'payments', 'invoice', 'table', 'customer', 'cashier', 'branch']);
        $this->paymentService->ensureInvoice($order);
        $order->load('invoice');

        if ($request->query('format') === 'pdf') {
            $pdf = Pdf::loadView('print.invoice-a4', ['order' => $order, 'isPdf' => true]);
            return $pdf->download(($order->invoice?->invoice_number ?? $order->order_number) . '.pdf');
        }
        return view('print.invoice-a4', ['order' => $order, 'isPdf' => false]);
    }

    public function printClosingReport(Request $request, CashierShift $shift)
    {
        BranchContextService::assertCanAccess($shift->branch_id, $request->user());
        $shift->load(['branch', 'register', 'user', 'movements']);
        return view('print.closing-report', compact('shift'));
    }
}
