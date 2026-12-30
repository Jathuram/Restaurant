<?php

namespace App\Http\Controllers;

use App\Models\DiningArea;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\BranchContextService;
use App\Services\OrderService;
use Illuminate\Http\Request;

class WaiterController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $areas = DiningArea::where('branch_id', $branchId)
            ->with(['tables' => fn ($q) => $q->with('activeOrder.items')->orderBy('table_number')])
            ->orderBy('sort_order')
            ->get();

        $activeOrders = Order::with(['table', 'items', 'kitchenTickets'])
            ->where('branch_id', $branchId)
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready', 'served'])
            ->orderByRaw("CASE status WHEN 'ready' THEN 1 WHEN 'served' THEN 2 WHEN 'preparing' THEN 3 WHEN 'accepted' THEN 4 ELSE 5 END")
            ->latest()
            ->get();

        $allTables = RestaurantTable::where('branch_id', $branchId)->orderBy('table_number')->get();

        return view('waiter.index', compact('areas', 'activeOrders', 'allTables'));
    }

    public function markServed(Request $request, Order $order)
    {
        BranchContextService::assertCanAccess($order->branch_id, $request->user());
        $order->items()->where('status', 'ready')->update(['status' => 'served']);
        $this->orderService->updateStatus($order, 'served');
        return back()->with('success', "Order {$order->order_number} marked as served.");
    }
}
