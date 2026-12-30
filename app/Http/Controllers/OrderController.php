<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\BranchContextService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService,
        private PaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $orders = Order::with(['table', 'customer', 'waiter', 'branch'])
            ->where('branch_id', $branchId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('order_type'), fn ($q) => $q->where('order_type', $request->order_type))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->payment_status))
            ->when($request->filled('search'), fn ($q) => $q->where('order_number', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $order->load(['items.modifiers', 'kitchenTickets.items', 'payments.receiver', 'refunds', 'invoice', 'table', 'customer', 'waiter', 'cashier', 'deliveryOrder.driver', 'branch']);
        $tables = RestaurantTable::where('branch_id', $order->branch_id)->orderBy('table_number')->get();
        $mergeCandidates = Order::where('branch_id', $order->branch_id)
            ->where('id', '!=', $order->id)
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready', 'served'])
            ->get();
        $menuItems = MenuItem::where('is_active', true)->where('is_available', true)->orderBy('name')->get(['id', 'name', 'base_price']);

        return view('orders.show', compact('order', 'tables', 'mergeCandidates', 'menuItems'));
    }

    public function addItems(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $data = $request->validate([
            'menu_item_id' => ['required', 'exists:menu_items,id'],
            'quantity' => ['required', 'numeric', 'min:1'],
            'special_instructions' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            $this->orderService->addItemsToOrder($order, [$data]);
            return back()->with('success', 'Item added and sent to kitchen.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $data = $request->validate([
            'status' => ['required', 'in:pending,accepted,preparing,ready,served,completed,cancelled'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        if ($data['status'] === 'cancelled' && !$request->user()->hasPermission('orders.cancel')) {
            abort(403, 'You are not authorized to cancel orders.');
        }
        $this->orderService->updateStatus($order, $data['status'], $data['reason'] ?? null);
        return back()->with('success', "Order status updated to {$data['status']}.");
    }

    public function transferTable(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $data = $request->validate(['table_id' => ['required', 'exists:restaurant_tables,id']]);
        $this->orderService->transferTable($order, (int) $data['table_id']);
        return back()->with('success', 'Order transferred to new table.');
    }

    public function merge(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $data = $request->validate(['secondary_order_id' => ['required', 'exists:orders,id']]);
        $secondary = Order::findOrFail($data['secondary_order_id']);
        try {
            $this->orderService->mergeOrders($order, $secondary);
            return back()->with('success', "Merged {$secondary->order_number} into {$order->order_number}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function split(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $data = $request->validate(['quantities' => ['required', 'array']]);
        try {
            $child = $this->orderService->splitOrder($order, $data['quantities']);
            return redirect()->route('orders.show', $child)->with('success', "Split into new order {$child->order_number}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function requestBill(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $order->update(['bill_requested' => true]);
        $this->paymentService->ensureInvoice($order);
        return back()->with('success', 'Bill requested and invoice generated.');
    }
}
