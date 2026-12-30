<?php

namespace App\Services;

use App\Models\DeliveryOrder;
use App\Models\DeliveryZone;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketItem;
use App\Models\MenuItem;
use App\Models\MenuModifier;
use App\Models\MenuVariation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\RestaurantTable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private InventoryService $inventoryService) {}

    public function createOrder(array $data): Order
    {
        if (!empty($data['idempotency_key'])) {
            $existing = Order::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load(['items.modifiers', 'kitchenTickets']);
            }
        }

        return DB::transaction(function () use ($data) {
            $branchId = (int) $data['branch_id'];
            $orderType = $data['order_type'] ?? 'dine_in';
            $orderSource = $data['order_source'] ?? 'pos';
            $isHeld = !empty($data['hold']);

            $taxRate = isset($data['tax_rate'])
                ? (float) $data['tax_rate']
                : (float) SettingService::get('tax_rate', 0, $branchId);

            $serviceChargeRate = isset($data['service_charge_rate'])
                ? (float) $data['service_charge_rate']
                : ($orderType === 'dine_in' ? (float) SettingService::get('service_charge_rate', 10, $branchId) : 0);

            $deliveryCharge = (float) ($data['delivery_charge'] ?? 0);
            if ($orderType === 'delivery' && !empty($data['delivery_zone_id']) && $deliveryCharge <= 0) {
                $zone = DeliveryZone::find($data['delivery_zone_id']);
                $deliveryCharge = (float) ($zone?->charge ?? 0);
            }

            $order = Order::create([
                'branch_id' => $branchId,
                'order_number' => SettingService::generateSequence('orders', 'order_number', 'ORD'),
                'order_type' => $orderType,
                'order_source' => $orderSource,
                'status' => $isHeld ? 'held' : 'pending',
                'table_id' => $orderType === 'dine_in' ? ($data['table_id'] ?? null) : null,
                'customer_id' => $data['customer_id'] ?? null,
                'waiter_id' => $data['waiter_id'] ?? (Auth::user()?->hasRole('waiter') ? Auth::id() : null),
                'cashier_id' => Auth::id(),
                'guest_count' => (int) ($data['guest_count'] ?? 1),
                'order_discount_type' => $data['order_discount_type'] ?? null,
                'order_discount_value' => (float) ($data['order_discount_value'] ?? 0),
                'tax_rate' => $taxRate,
                'service_charge_rate' => $serviceChargeRate,
                'delivery_charge' => $deliveryCharge,
                'is_priority' => !empty($data['is_priority']),
                'notes' => $data['notes'] ?? null,
                'kitchen_notes' => $data['kitchen_notes'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $this->attachItems($order, $data['items'] ?? [], $branchId);
            $this->recalculateTotals($order);

            if ($orderType === 'delivery' || (!empty($data['delivery_address']) && in_array($orderType, ['delivery', 'online'], true))) {
                DeliveryOrder::create([
                    'order_id' => $order->id,
                    'branch_id' => $branchId,
                    'delivery_zone_id' => $data['delivery_zone_id'] ?? null,
                    'customer_name' => $data['customer_name'] ?? $order->customer?->name ?? 'Delivery Customer',
                    'customer_phone' => $data['customer_phone'] ?? $order->customer?->phone ?? '',
                    'delivery_address' => $data['delivery_address'] ?? '',
                    'landmark' => $data['landmark'] ?? null,
                    'delivery_charge' => $deliveryCharge,
                    'cod_amount' => ($data['payment_mode'] ?? 'cod') === 'cod' ? $order->grand_total : 0,
                    'status' => 'pending',
                    'notes' => $data['notes'] ?? null,
                ]);
            }

            if (!$isHeld && ($data['send_to_kitchen'] ?? true)) {
                $this->sendToKitchen($order);
            }

            if ($order->table_id && !$isHeld) {
                RestaurantTable::whereKey($order->table_id)->update(['status' => 'occupied']);
            }

            $stockStage = SettingService::get('stock_consumption_stage', 'sent_to_kitchen', $branchId);
            if (!$isHeld && $stockStage === 'sent_to_kitchen') {
                $this->inventoryService->deductForOrder($order);
            }

            NotificationService::notify(
                'new_order',
                "New Order {$order->order_number}",
                sprintf('%s order (%s) — %s', ucfirst(str_replace('_', ' ', $order->order_type)), $order->table?->table_number ? "Table {$order->table->table_number}" : ucfirst($order->order_source), SettingService::money($order->grand_total)),
                route('orders.show', $order),
                'info',
                $branchId
            );

            AuditLogService::log('created', 'orders', "Created order {$order->order_number}", $order, null, ['grand_total' => $order->grand_total, 'type' => $order->order_type], $branchId);

            return $order->fresh(['items.modifiers', 'kitchenTickets.items', 'table', 'customer', 'deliveryOrder']);
        });
    }

    public function addItemsToOrder(Order $order, array $items): Order
    {
        return DB::transaction(function () use ($order, $items) {
            if ($order->isFinalized()) {
                throw new \RuntimeException('Cannot modify a finalized order.');
            }
            $this->attachItems($order, $items, $order->branch_id);
            $this->recalculateTotals($order);

            if ($order->status !== 'held') {
                $this->sendToKitchen($order);
            }

            return $order->fresh(['items.modifiers', 'kitchenTickets.items']);
        });
    }

    private function attachItems(Order $order, array $items, int $branchId): void
    {
        foreach ($items as $row) {
            $menuItem = MenuItem::with('branchSettings')->findOrFail($row['menu_item_id']);
            $qty = max(0.01, (float) ($row['quantity'] ?? 1));
            $variation = !empty($row['menu_variation_id']) ? MenuVariation::find($row['menu_variation_id']) : null;
            $unitPrice = $variation ? (float) $variation->selling_price : $menuItem->effectivePrice($branchId);

            $modifierIds = $row['modifier_ids'] ?? [];
            $modifiers = !empty($modifierIds) ? MenuModifier::whereIn('id', $modifierIds)->get() : collect();
            $modifierUnitTotal = (float) $modifiers->sum('price');

            $lineGross = ($unitPrice + $modifierUnitTotal) * $qty;
            $discType = $row['discount_type'] ?? null;
            $discVal = (float) ($row['discount_value'] ?? 0);
            $discAmount = 0;
            if ($discType === 'percent' && $discVal > 0) {
                $discAmount = min($lineGross, round($lineGross * ($discVal / 100), 2));
            } elseif ($discType === 'fixed' && $discVal > 0) {
                $discAmount = min($lineGross, round($discVal, 2));
            }

            $lineTotal = max(0, round($lineGross - $discAmount, 2));

            $orderItem = OrderItem::create([
                'order_id' => $order->id,
                'menu_item_id' => $menuItem->id,
                'menu_variation_id' => $variation?->id,
                'item_name' => $menuItem->name,
                'variation_name' => $variation?->name,
                'kitchen_station' => $menuItem->kitchen_station ?: ($menuItem->category?->kitchen_station ?? 'Main Kitchen'),
                'quantity' => $qty,
                'unit_price' => round($unitPrice, 2),
                'modifier_total' => round($modifierUnitTotal, 2),
                'discount_type' => $discType,
                'discount_value' => $discVal,
                'discount_amount' => $discAmount,
                'tax_rate' => (float) ($menuItem->tax_rate ?? $order->tax_rate),
                'line_total' => $lineTotal,
                'status' => 'pending',
                'special_instructions' => $row['special_instructions'] ?? null,
                'sent_to_kitchen' => false,
            ]);

            foreach ($modifiers as $mod) {
                OrderItemModifier::create([
                    'order_item_id' => $orderItem->id,
                    'menu_modifier_id' => $mod->id,
                    'modifier_name' => $mod->name,
                    'price' => $mod->price,
                    'quantity' => 1,
                ]);
            }
        }
    }

    public function recalculateTotals(Order $order): Order
    {
        $order->load('items');
        $subtotal = 0;
        $itemDiscounts = 0;

        foreach ($order->items as $item) {
            if ($item->status === 'cancelled') {
                continue;
            }
            $subtotal += ((float) $item->unit_price + (float) $item->modifier_total) * (float) $item->quantity;
            $itemDiscounts += (float) $item->discount_amount;
        }

        $afterItemDiscounts = max(0, $subtotal - $itemDiscounts);
        $orderDiscAmount = 0;
        if ($order->order_discount_type === 'percent' && (float) $order->order_discount_value > 0) {
            $orderDiscAmount = min($afterItemDiscounts, round($afterItemDiscounts * ((float) $order->order_discount_value / 100), 2));
        } elseif ($order->order_discount_type === 'fixed' && (float) $order->order_discount_value > 0) {
            $orderDiscAmount = min($afterItemDiscounts, round((float) $order->order_discount_value, 2));
        }

        $taxableBase = max(0, $afterItemDiscounts - $orderDiscAmount);
        $serviceCharge = round($taxableBase * ((float) $order->service_charge_rate / 100), 2);
        $taxAmount = round($taxableBase * ((float) $order->tax_rate / 100), 2);
        $grandTotal = round($taxableBase + $serviceCharge + $taxAmount + (float) $order->delivery_charge, 2);

        $paid = (float) $order->payments()->where('status', 'completed')->sum('amount');
        $refunded = (float) $order->refunds()->where('status', 'completed')->sum('amount');
        $netPaid = max(0, round($paid - $refunded, 2));
        $balanceDue = max(0, round($grandTotal - $netPaid, 2));

        $paymentStatus = 'unpaid';
        if ($refunded > 0 && $refunded >= $paid && $paid > 0) {
            $paymentStatus = 'refunded';
        } elseif ($refunded > 0 && $netPaid > 0) {
            $paymentStatus = 'partially_refunded';
        } elseif ($netPaid >= $grandTotal && $grandTotal > 0) {
            $paymentStatus = 'paid';
        } elseif ($netPaid > 0) {
            $paymentStatus = 'partial';
        }

        $order->update([
            'subtotal' => round($subtotal, 2),
            'item_discount_total' => round($itemDiscounts, 2),
            'order_discount_amount' => round($orderDiscAmount, 2),
            'service_charge_amount' => $serviceCharge,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
            'paid_amount' => $netPaid,
            'balance_due' => $balanceDue,
            'payment_status' => $paymentStatus,
        ]);

        return $order;
    }

    public function sendToKitchen(Order $order): array
    {
        $unsent = $order->items()->where('sent_to_kitchen', false)->where('status', '!=', 'cancelled')->with('modifiers')->get();
        if ($unsent->isEmpty()) {
            return [];
        }

        $grouped = $unsent->groupBy(fn ($item) => $item->kitchen_station ?: 'Main Kitchen');
        $tickets = [];
        $tableLabel = $order->table?->table_number ? ('Table ' . $order->table->table_number) : ucfirst(str_replace('_', ' ', $order->order_type));

        foreach ($grouped as $station => $stationItems) {
            $ticket = KitchenTicket::create([
                'order_id' => $order->id,
                'branch_id' => $order->branch_id,
                'ticket_number' => SettingService::generateSequence('kitchen_tickets', 'ticket_number', 'KOT'),
                'kitchen_station' => $station,
                'table_label' => $tableLabel,
                'order_type' => $order->order_type,
                'status' => 'pending',
                'is_priority' => $order->is_priority,
                'notes' => $order->kitchen_notes ?: $order->notes,
            ]);

            foreach ($stationItems as $item) {
                $modSummary = $item->modifiers->pluck('modifier_name')->implode(', ');
                KitchenTicketItem::create([
                    'kitchen_ticket_id' => $ticket->id,
                    'order_item_id' => $item->id,
                    'item_name' => $item->item_name,
                    'variation_name' => $item->variation_name,
                    'modifiers_summary' => $modSummary ?: null,
                    'quantity' => $item->quantity,
                    'special_instructions' => $item->special_instructions,
                    'status' => 'pending',
                ]);
                $item->update(['sent_to_kitchen' => true]);
            }

            $tickets[] = $ticket;
        }

        if ($order->status === 'held' || !$order->sent_to_kitchen_at) {
            $order->update([
                'status' => $order->status === 'held' ? 'pending' : $order->status,
                'sent_to_kitchen_at' => now(),
            ]);
        }

        return $tickets;
    }

    public function updateStatus(Order $order, string $newStatus, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $reason) {
            $updates = ['status' => $newStatus];
            match ($newStatus) {
                'accepted' => $updates['accepted_at'] = $order->accepted_at ?? now(),
                'preparing' => $updates['preparing_at'] = $order->preparing_at ?? now(),
                'ready' => $updates['ready_at'] = $order->ready_at ?? now(),
                'served' => $updates['served_at'] = $order->served_at ?? now(),
                'completed' => $updates['completed_at'] = $order->completed_at ?? now(),
                default => null,
            };

            if ($newStatus === 'cancelled') {
                $updates['cancelled_at'] = now();
                $updates['cancel_reason'] = $reason;
                $updates['approved_by'] = Auth::id();
                $order->kitchenTickets()->whereNotIn('status', ['completed', 'cancelled'])->update(['status' => 'cancelled']);
                $this->inventoryService->reverseForOrder($order, $reason ?: 'Order cancelled');
            }

            if ($newStatus === 'completed') {
                $stockStage = SettingService::get('stock_consumption_stage', 'sent_to_kitchen', $order->branch_id);
                if ($stockStage === 'completed' || !$order->stock_deducted_at) {
                    $this->inventoryService->deductForOrder($order);
                }
            }

            $order->update($updates);

            if ($newStatus === 'ready') {
                NotificationService::notify(
                    'order_ready',
                    "Order Ready: {$order->order_number}",
                    "Order {$order->order_number} is ready to serve/pickup.",
                    route('waiter.index'),
                    'success',
                    $order->branch_id
                );
            }

            if ($order->table_id) {
                $table = RestaurantTable::find($order->table_id);
                $table?->refreshStatusFromOperations();
            }

            AuditLogService::log('status_changed', 'orders', "Order {$order->order_number} -> {$newStatus}", $order, null, ['status' => $newStatus, 'reason' => $reason], $order->branch_id);

            return $order->fresh();
        });
    }

    public function transferTable(Order $order, int $targetTableId): Order
    {
        return DB::transaction(function () use ($order, $targetTableId) {
            $oldTableId = $order->table_id;
            $targetTable = RestaurantTable::findOrFail($targetTableId);
            BranchContextService::assertCanAccess($targetTable->branch_id);

            $order->update(['table_id' => $targetTable->id]);
            $order->kitchenTickets()->update(['table_label' => 'Table ' . $targetTable->table_number]);
            $targetTable->update(['status' => 'occupied']);

            if ($oldTableId && $oldTableId !== $targetTable->id) {
                RestaurantTable::find($oldTableId)?->refreshStatusFromOperations();
            }

            AuditLogService::log('table_transferred', 'orders', "Transferred {$order->order_number} to Table {$targetTable->table_number}", $order);
            return $order->fresh(['table']);
        });
    }

    public function mergeOrders(Order $primary, Order $secondary): Order
    {
        return DB::transaction(function () use ($primary, $secondary) {
            if ($primary->id === $secondary->id) {
                throw new \RuntimeException('Cannot merge an order into itself.');
            }
            if ($primary->branch_id !== $secondary->branch_id) {
                throw new \RuntimeException('Cannot merge orders from different branches.');
            }

            foreach ($secondary->items as $item) {
                $item->update(['order_id' => $primary->id]);
            }
            foreach ($secondary->kitchenTickets as $ticket) {
                $ticket->update(['order_id' => $primary->id]);
            }
            foreach ($secondary->payments as $payment) {
                $payment->update(['order_id' => $primary->id]);
            }

            $oldTableId = $secondary->table_id;
            $secondary->update([
                'status' => 'cancelled',
                'merged_parent_order_id' => $primary->id,
                'cancel_reason' => "Merged into {$primary->order_number}",
                'cancelled_at' => now(),
            ]);

            $this->recalculateTotals($primary);

            if ($oldTableId && $oldTableId !== $primary->table_id) {
                RestaurantTable::find($oldTableId)?->refreshStatusFromOperations();
            }

            AuditLogService::log('merged', 'orders', "Merged {$secondary->order_number} into {$primary->order_number}", $primary);
            return $primary->fresh(['items.modifiers', 'payments']);
        });
    }

    public function splitOrder(Order $order, array $itemQuantities): Order
    {
        return DB::transaction(function () use ($order, $itemQuantities) {
            if ($order->isFinalized()) {
                throw new \RuntimeException('Cannot split a finalized order.');
            }

            $child = Order::create([
                'branch_id' => $order->branch_id,
                'order_number' => SettingService::generateSequence('orders', 'order_number', 'ORD'),
                'order_type' => $order->order_type,
                'order_source' => $order->order_source,
                'status' => $order->status,
                'table_id' => $order->table_id,
                'customer_id' => $order->customer_id,
                'waiter_id' => $order->waiter_id,
                'cashier_id' => Auth::id(),
                'split_from_order_id' => $order->id,
                'guest_count' => 1,
                'tax_rate' => $order->tax_rate,
                'service_charge_rate' => $order->service_charge_rate,
                'notes' => "Split from {$order->order_number}",
            ]);

            $movedAny = false;
            foreach ($itemQuantities as $orderItemId => $moveQty) {
                $moveQty = (float) $moveQty;
                if ($moveQty <= 0) {
                    continue;
                }
                $item = $order->items()->with('modifiers')->find($orderItemId);
                if (!$item) {
                    continue;
                }

                if ($moveQty >= (float) $item->quantity) {
                    $item->update(['order_id' => $child->id]);
                } else {
                    $ratio = $moveQty / (float) $item->quantity;
                    $newItem = $item->replicate();
                    $newItem->order_id = $child->id;
                    $newItem->quantity = $moveQty;
                    $newItem->discount_amount = round((float) $item->discount_amount * $ratio, 2);
                    $newItem->line_total = round((float) $item->line_total * $ratio, 2);
                    $newItem->save();

                    foreach ($item->modifiers as $mod) {
                        $m = $mod->replicate();
                        $m->order_item_id = $newItem->id;
                        $m->save();
                    }

                    $remQty = (float) $item->quantity - $moveQty;
                    $remRatio = $remQty / (float) $item->quantity;
                    $item->update([
                        'quantity' => $remQty,
                        'discount_amount' => round((float) $item->discount_amount * $remRatio, 2),
                        'line_total' => round((float) $item->line_total * $remRatio, 2),
                    ]);
                }
                $movedAny = true;
            }

            if (!$movedAny) {
                throw new \RuntimeException('Select at least one item quantity to split.');
            }

            $this->recalculateTotals($order);
            $this->recalculateTotals($child);

            AuditLogService::log('split', 'orders', "Split {$child->order_number} from {$order->order_number}", $order);
            return $child->fresh(['items.modifiers']);
        });
    }
}
