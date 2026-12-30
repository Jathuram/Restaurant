<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\InventoryStock;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Services\BranchContextService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $branches = BranchContextService::accessibleBranches($user);
        $activeBranchId = BranchContextService::activeBranchId($user);

        $branchFilter = $request->query('branch_id', 'active');
        $branchIds = match (true) {
            $branchFilter === 'all' && $user->isGlobalAdmin() => $branches->pluck('id')->all(),
            is_numeric($branchFilter) && $user->canAccessBranch((int) $branchFilter) => [(int) $branchFilter],
            default => $activeBranchId ? [$activeBranchId] : $branches->pluck('id')->all(),
        };

        $activeBranchLabel = $branchFilter === 'all'
            ? 'All Branches'
            : ($branches->firstWhere('id', $branchIds[0] ?? null)?->name ?? 'All Branches');

        $dateFrom = $request->filled('date_from') ? Carbon::parse($request->date_from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $dateTo = $request->filled('date_to') ? Carbon::parse($request->date_to)->endOfDay() : now()->endOfDay();

        $todayOrdersQuery = Order::whereIn('branch_id', $branchIds)
            ->whereDate('created_at', today())
            ->where('status', '!=', 'cancelled');

        $todaySales = (float) (clone $todayOrdersQuery)->whereIn('payment_status', ['paid', 'partial'])->sum('paid_amount');
        if ($todaySales <= 0) {
            $todaySales = (float) Payment::whereIn('branch_id', $branchIds)->whereDate('paid_at', today())->where('status', 'completed')->sum('amount');
        }
        $todayOrdersCount = (clone $todayOrdersQuery)->count();

        $periodOrders = Order::whereIn('branch_id', $branchIds)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', '!=', 'cancelled');
        $totalRevenue = (float) (clone $periodOrders)->sum('grand_total');

        $cogs = (float) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->whereIn('orders.branch_id', $branchIds)
            ->whereBetween('orders.created_at', [$dateFrom, $dateTo])
            ->where('orders.status', '!=', 'cancelled')
            ->where('order_items.status', '!=', 'cancelled')
            ->sum(DB::raw('order_items.quantity * COALESCE(menu_items.cost_price, 0)'));

        $grossProfit = max(0, $totalRevenue - $cogs);
        $totalExpenses = (float) Expense::whereIn('branch_id', $branchIds)
            ->whereBetween('expense_date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->where('status', 'approved')
            ->sum('amount');
        $estNetProfit = $totalRevenue - $totalExpenses;
        $totalCustomers = Customer::count();

        $tableCounts = RestaurantTable::whereIn('branch_id', $branchIds)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $totalTables = max(0, (int) $tableCounts->sum());
        $activeTables = (int) ($tableCounts['occupied'] ?? 0);
        $availableTables = (int) ($tableCounts['available'] ?? 0);
        $reservedTables = (int) ($tableCounts['reserved'] ?? 0);
        $cleaningTables = (int) ($tableCounts['cleaning'] ?? 0);

        $pendingKitchen = KitchenTicket::whereIn('branch_id', $branchIds)
            ->whereIn('status', ['pending', 'accepted', 'preparing'])
            ->count();
        $readyKitchen = KitchenTicket::whereIn('branch_id', $branchIds)
            ->where('status', 'ready')
            ->count();
        $completedOrders = Order::whereIn('branch_id', $branchIds)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', 'completed')
            ->count();

        $lowStockItems = InventoryStock::with(['ingredient.baseUnit', 'branch'])
            ->whereIn('branch_id', $branchIds)
            ->whereHas('ingredient', fn ($q) => $q->whereColumn('inventory_stocks.quantity', '<=', 'ingredients.minimum_stock'))
            ->orderBy('quantity')
            ->limit(8)
            ->get();

        $lowStockValue = (float) InventoryStock::whereIn('branch_id', $branchIds)
            ->sum(DB::raw('quantity * average_cost'));

        // 6-Month Revenue vs Expenses Bar Chart
        $monthLabels = [];
        $monthRevenue = [];
        $monthExpenses = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $start = $m->copy()->startOfMonth();
            $end = $m->copy()->endOfMonth();
            $monthLabels[] = $m->format('M Y');
            $monthRevenue[] = round((float) Order::whereIn('branch_id', $branchIds)
                ->whereBetween('created_at', [$start, $end])
                ->where('status', '!=', 'cancelled')
                ->sum('grand_total'), 2);
            $monthExpenses[] = round((float) Expense::whereIn('branch_id', $branchIds)
                ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
                ->where('status', 'approved')
                ->sum('amount'), 2);
        }

        // Today's Schedule (Live kitchen tickets + today reservations)
        $activeTickets = KitchenTicket::with('order')
            ->whereIn('branch_id', $branchIds)
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready'])
            ->latest()
            ->limit(4)
            ->get();

        $todayReservations = Reservation::with('table')
            ->whereIn('branch_id', $branchIds)
            ->whereDate('reservation_date', today())
            ->whereIn('status', ['confirmed', 'pending', 'seated'])
            ->orderBy('start_time')
            ->limit(3)
            ->get();

        $bestSellers = OrderItem::query()
            ->select('item_name', DB::raw('SUM(quantity) as qty_sold'), DB::raw('SUM(line_total) as revenue'))
            ->whereHas('order', fn ($q) => $q->whereIn('branch_id', $branchIds)->whereBetween('created_at', [$dateFrom, $dateTo])->where('status', '!=', 'cancelled'))
            ->where('status', '!=', 'cancelled')
            ->groupBy('item_name')
            ->orderByDesc('qty_sold')
            ->limit(5)
            ->get();

        $paymentBreakdown = Payment::whereIn('branch_id', $branchIds)
            ->whereBetween('paid_at', [$dateFrom, $dateTo])
            ->where('status', 'completed')
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method');

        $branchPerformance = Branch::whereIn('id', $branches->pluck('id')->all())
            ->withCount(['orders as period_orders_count' => fn ($q) => $q->whereBetween('created_at', [$dateFrom, $dateTo])->where('status', '!=', 'cancelled')])
            ->withSum(['orders as period_revenue' => fn ($q) => $q->whereBetween('created_at', [$dateFrom, $dateTo])->where('status', '!=', 'cancelled')], 'grand_total')
            ->get();

        $recentTransactions = Order::with(['branch', 'table', 'customer'])
            ->whereIn('branch_id', $branchIds)
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.index', compact(
            'branches', 'branchFilter', 'activeBranchId', 'activeBranchLabel', 'dateFrom', 'dateTo',
            'todaySales', 'todayOrdersCount', 'totalRevenue', 'grossProfit', 'totalExpenses', 'estNetProfit',
            'totalCustomers', 'totalTables', 'activeTables', 'availableTables', 'reservedTables', 'cleaningTables',
            'pendingKitchen', 'readyKitchen', 'completedOrders', 'lowStockItems', 'lowStockValue',
            'monthLabels', 'monthRevenue', 'monthExpenses', 'activeTickets', 'todayReservations',
            'bestSellers', 'paymentBreakdown', 'branchPerformance', 'recentTransactions'
        ));
    }

    public function switchBranch(Request $request)
    {
        $request->validate(['branch_id' => ['required', 'integer', 'exists:branches,id']]);
        $branchId = (int) $request->branch_id;
        BranchContextService::assertCanAccess($branchId, $request->user());
        session(['active_branch_id' => $branchId]);
        return back()->with('success', 'Active branch switched.');
    }
}
