<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryZone;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Models\User;
use App\Services\BranchContextService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\SettingService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private PaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $categories = MenuCategory::where('is_active', true)->orderBy('sort_order')->get();
        $items = MenuItem::with(['variations', 'modifiers', 'branchSettings', 'category'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($i) => $i->isAvailableForBranch($branchId))
            ->values()
            ->map(function ($item) use ($branchId) {
                return [
                    'id' => $item->id,
                    'category_id' => $item->category_id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'image' => $item->image,
                    'price' => $item->effectivePrice($branchId),
                    'is_veg' => $item->is_veg,
                    'is_spicy' => $item->is_spicy,
                    'station' => $item->kitchen_station,
                    'variations' => $item->variations->where('is_active', true)->map(fn ($v) => [
                        'id' => $v->id, 'name' => $v->name, 'price' => (float) $v->selling_price,
                    ])->values(),
                    'modifiers' => $item->modifiers->where('is_active', true)->map(fn ($m) => [
                        'id' => $m->id, 'name' => $m->name, 'group' => $m->group_name, 'price' => (float) $m->price,
                    ])->values(),
                ];
            });

        $tables = RestaurantTable::where('branch_id', $branchId)->where('is_active', true)->orderBy('table_number')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone', 'membership_level', 'discount_percent']);
        $waiters = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['waiter', 'branch_manager', 'cashier']))->orderBy('name')->get(['id', 'name']);
        $zones = DeliveryZone::where('branch_id', $branchId)->where('is_active', true)->get();

        $heldOrders = Order::with(['items', 'table', 'customer'])
            ->where('branch_id', $branchId)
            ->where('status', 'held')
            ->latest()
            ->get();

        $activeOrders = Order::with(['table', 'customer'])
            ->withCount('items')
            ->where('branch_id', $branchId)
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready', 'served'])
            ->latest()
            ->limit(30)
            ->get();

        $taxRate = (float) SettingService::get('tax_rate', 8, $branchId);
        $serviceChargeRate = (float) SettingService::get('service_charge_rate', 10, $branchId);
        $preselectTable = $request->query('table_id');

        return view('pos.index', compact(
            'categories', 'items', 'tables', 'customers', 'waiters', 'zones',
            'heldOrders', 'activeOrders', 'taxRate', 'serviceChargeRate', 'branchId', 'preselectTable'
        ));
    }

    public function runningOrders(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $orders = Order::with(['table', 'customer'])
            ->withCount('items')
            ->where('branch_id', $branchId)
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready', 'served'])
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn ($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'order_type' => $o->order_type,
                'table_label' => $o->table?->table_number ? ('T' . $o->table->table_number) : ucfirst(str_replace('_', ' ', $o->order_type)),
                'customer_name' => $o->customer?->name ?? 'Walk-in',
                'status' => $o->status,
                'items_count' => (int) $o->items_count,
                'grand_total' => (float) $o->grand_total,
                'is_priority' => (bool) $o->is_priority,
                'created_at_time' => $o->created_at?->format('H:i'),
                'order_url' => route('orders.show', $o),
            ]);

        return response()->json(['orders' => $orders, 'count' => $orders->count()]);
    }

    public function customerDisplay(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $branch = \App\Models\Branch::find($branchId);
        return view('pos.customer-display', compact('branch'));
    }

    public function store(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'order_type' => ['required', 'in:dine_in,takeaway,delivery,online'],
            'table_id' => ['nullable', 'exists:restaurant_tables,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'waiter_id' => ['nullable', 'exists:users,id'],
            'guest_count' => ['nullable', 'integer', 'min:1'],
            'order_discount_type' => ['nullable', 'in:fixed,percent'],
            'order_discount_value' => ['nullable', 'numeric', 'min:0'],
            'delivery_zone_id' => ['nullable', 'exists:delivery_zones,id'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
            'kitchen_notes' => ['nullable', 'string', 'max:500'],
            'is_priority' => ['nullable', 'boolean'],
            'hold' => ['nullable', 'boolean'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'exists:menu_items,id'],
            'items.*.menu_variation_id' => ['nullable', 'exists:menu_variations,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.5'],
            'items.*.modifier_ids' => ['nullable', 'array'],
            'items.*.discount_type' => ['nullable', 'in:fixed,percent'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.special_instructions' => ['nullable', 'string', 'max:255'],
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required_with:payments', 'in:cash,card,bank_transfer,qr,other'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0.01'],
            'payments.*.tendered_amount' => ['nullable', 'numeric', 'min:0'],
            'payments.*.reference_number' => ['nullable', 'string', 'max:100'],
        ]);

        // Restrict large discounts to authorized users
        if ((float) ($data['order_discount_value'] ?? 0) > 0 && !$request->user()->hasPermission('orders.discount')) {
            return response()->json(['message' => 'You are not authorized to apply discounts.'], 403);
        }

        try {
            $order = $this->orderService->createOrder([
                ...$data,
                'branch_id' => $branchId,
                'order_source' => 'pos',
                'send_to_kitchen' => empty($data['hold']),
            ]);

            if (!empty($data['payments']) && empty($data['hold'])) {
                $this->paymentService->recordPayments(
                    $order,
                    $data['payments'],
                    $data['idempotency_key'] ? ($data['idempotency_key'] . ':pay') : null,
                    $order->order_type === 'takeaway'
                );
                $order->refresh();
            }

            return response()->json([
                'ok' => true,
                'message' => !empty($data['hold'])
                    ? "Order {$order->order_number} placed on hold."
                    : "Order {$order->order_number} sent to kitchen.",
                'order' => $order->load(['items', 'table', 'invoice']),
                'receipt_url' => route('print.receipt', ['order' => $order->id, 'width' => '80']),
                'kot_url' => route('print.kot', ['order' => $order->id]),
                'order_url' => route('orders.show', $order),
            ], 201);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function resume(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        if ($order->status !== 'held') {
            return back()->with('error', 'Only held orders can be resumed.');
        }
        $this->orderService->sendToKitchen($order);
        if ($order->table_id) {
            $order->table->update(['status' => 'occupied']);
        }
        return redirect()->route('orders.show', $order)->with('success', "Order {$order->order_number} resumed and sent to kitchen.");
    }
}
