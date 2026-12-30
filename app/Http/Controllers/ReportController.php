<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\InventoryStock;
use App\Models\KitchenTicket;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Refund;
use App\Models\Supplier;
use App\Services\BranchContextService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $data = $this->buildReportData($request);
        if ($request->query('export') === 'csv') {
            return $this->exportCsv($data);
        }
        if ($request->query('export') === 'pdf') {
            $pdf = Pdf::loadView('reports.pdf', $data)->setPaper('a4', 'landscape');
            return $pdf->download("restaurant365-{$data['type']}-report.pdf");
        }
        return view('reports.index', $data);
    }

    private function buildReportData(Request $request): array
    {
        $user = $request->user();
        $branches = BranchContextService::accessibleBranches($user);
        $activeBranchId = BranchContextService::activeBranchId($user);
        $branchFilter = $request->query('branch_id', 'active');
        $branchIds = match (true) {
            $branchFilter === 'all' && $user->isGlobalAdmin() => $branches->pluck('id')->all(),
            is_numeric($branchFilter) && $user->canAccessBranch((int) $branchFilter) => [(int) $branchFilter],
            default => [$activeBranchId],
        };

        $dateFrom = $request->filled('date_from') ? Carbon::parse($request->date_from)->startOfDay() : now()->startOfMonth()->startOfDay();
        $dateTo = $request->filled('date_to') ? Carbon::parse($request->date_to)->endOfDay() : now()->endOfDay();
        $type = $request->query('type', 'sales_summary');

        $ordersQ = Order::whereIn('branch_id', $branchIds)
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->where('status', '!=', 'cancelled');

        $totalSales = (float) (clone $ordersQ)->sum('grand_total');
        $totalTax = (float) (clone $ordersQ)->sum('tax_amount');
        $totalService = (float) (clone $ordersQ)->sum('service_charge_amount');
        $totalDiscounts = (float) (clone $ordersQ)->sum(DB::raw('item_discount_total + order_discount_amount'));
        $totalRefunds = (float) Refund::whereIn('branch_id', $branchIds)->whereBetween('refunded_at', [$dateFrom, $dateTo])->sum('amount');
        $totalOrders = (clone $ordersQ)->count();

        $cogs = (float) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
            ->whereIn('orders.branch_id', $branchIds)
            ->whereBetween('orders.created_at', [$dateFrom, $dateTo])
            ->where('orders.status', '!=', 'cancelled')
            ->where('order_items.status', '!=', 'cancelled')
            ->sum(DB::raw('order_items.quantity * COALESCE(menu_items.cost_price, 0)'));

        $expenses = (float) Expense::whereIn('branch_id', $branchIds)
            ->whereBetween('expense_date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->where('status', 'approved')
            ->sum('amount');

        $grossProfit = $totalSales - $totalRefunds - $cogs;
        $netProfit = $grossProfit - $expenses;

        $rows = [];
        $headers = [];
        $title = 'Sales Summary';

        switch ($type) {
            case 'by_item':
                $title = 'Sales by Menu Item';
                $headers = ['Menu Item', 'Qty Sold', 'Revenue (LKR)', 'Est. Food Cost (LKR)', 'Gross Margin (LKR)'];
                $rows = OrderItem::query()
                    ->leftJoin('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
                    ->select(
                        'order_items.item_name',
                        DB::raw('SUM(order_items.quantity) as qty'),
                        DB::raw('SUM(order_items.line_total) as rev'),
                        DB::raw('SUM(order_items.quantity * COALESCE(menu_items.cost_price, 0)) as cost')
                    )
                    ->whereHas('order', fn ($q) => $q->whereIn('branch_id', $branchIds)->whereBetween('created_at', [$dateFrom, $dateTo])->where('status', '!=', 'cancelled'))
                    ->where('order_items.status', '!=', 'cancelled')
                    ->groupBy('order_items.item_name')
                    ->orderByDesc('rev')
                    ->get()
                    ->map(fn ($r) => [$r->item_name, number_format($r->qty, 2), number_format($r->rev, 2), number_format($r->cost, 2), number_format($r->rev - $r->cost, 2)])
                    ->all();
                break;

            case 'by_category':
                $title = 'Sales by Category';
                $headers = ['Category', 'Items Sold', 'Revenue (LKR)'];
                $rows = DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->leftJoin('menu_items', 'menu_items.id', '=', 'order_items.menu_item_id')
                    ->leftJoin('menu_categories', 'menu_categories.id', '=', 'menu_items.category_id')
                    ->whereIn('orders.branch_id', $branchIds)
                    ->whereBetween('orders.created_at', [$dateFrom, $dateTo])
                    ->where('orders.status', '!=', 'cancelled')
                    ->groupBy('menu_categories.name')
                    ->selectRaw("COALESCE(menu_categories.name, 'Uncategorized') as cat, SUM(order_items.quantity) as qty, SUM(order_items.line_total) as rev")
                    ->orderByDesc('rev')
                    ->get()
                    ->map(fn ($r) => [$r->cat, number_format($r->qty, 2), number_format($r->rev, 2)])
                    ->all();
                break;

            case 'by_payment':
                $title = 'Sales by Payment Method';
                $headers = ['Method', 'Transactions', 'Total Collected (LKR)'];
                $rows = Payment::whereIn('branch_id', $branchIds)
                    ->whereBetween('paid_at', [$dateFrom, $dateTo])
                    ->where('status', 'completed')
                    ->groupBy('method')
                    ->selectRaw('method, COUNT(*) as cnt, SUM(amount) as total')
                    ->get()
                    ->map(fn ($r) => [ucfirst(str_replace('_', ' ', $r->method)), $r->cnt, number_format($r->total, 2)])
                    ->all();
                break;

            case 'by_order_type':
                $title = 'Sales by Order Type (Dine-in / Takeaway / Delivery / Online)';
                $headers = ['Order Type', 'Orders', 'Total Sales (LKR)'];
                $rows = (clone $ordersQ)
                    ->groupBy('order_type')
                    ->selectRaw('order_type, COUNT(*) as cnt, SUM(grand_total) as total')
                    ->get()
                    ->map(fn ($r) => [ucfirst(str_replace('_', ' ', $r->order_type)), $r->cnt, number_format($r->total, 2)])
                    ->all();
                break;

            case 'by_branch':
                $title = 'Branch Performance Comparison';
                $headers = ['Branch', 'Orders', 'Sales (LKR)', 'Expenses (LKR)'];
                $rows = Branch::whereIn('id', $branches->pluck('id'))->get()->map(function ($b) use ($dateFrom, $dateTo) {
                    $s = (float) Order::where('branch_id', $b->id)->whereBetween('created_at', [$dateFrom, $dateTo])->where('status', '!=', 'cancelled')->sum('grand_total');
                    $c = Order::where('branch_id', $b->id)->whereBetween('created_at', [$dateFrom, $dateTo])->where('status', '!=', 'cancelled')->count();
                    $e = (float) Expense::where('branch_id', $b->id)->whereBetween('expense_date', [$dateFrom->toDateString(), $dateTo->toDateString()])->where('status', 'approved')->sum('amount');
                    return [$b->name, $c, number_format($s, 2), number_format($e, 2)];
                })->all();
                break;

            case 'by_staff':
                $title = 'Waiter & Cashier Performance';
                $headers = ['Staff Name', 'Role', 'Orders Handled', 'Total Sales (LKR)'];
                $rows = DB::table('orders')
                    ->join('users', 'users.id', '=', 'orders.cashier_id')
                    ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                    ->whereIn('orders.branch_id', $branchIds)
                    ->whereBetween('orders.created_at', [$dateFrom, $dateTo])
                    ->where('orders.status', '!=', 'cancelled')
                    ->groupBy('users.id', 'users.name', 'roles.name')
                    ->selectRaw('users.name, roles.name as role_name, COUNT(*) as cnt, SUM(orders.grand_total) as total')
                    ->orderByDesc('total')
                    ->get()
                    ->map(fn ($r) => [$r->name, $r->role_name ?? 'Staff', $r->cnt, number_format($r->total, 2)])
                    ->all();
                break;

            case 'inventory':
                $title = 'Inventory Stock & Valuation Report';
                $headers = ['Ingredient', 'SKU', 'On Hand', 'Min Stock', 'Avg Cost (LKR)', 'Valuation (LKR)'];
                $rows = InventoryStock::with(['ingredient.baseUnit'])
                    ->whereIn('branch_id', $branchIds)
                    ->get()
                    ->map(fn ($s) => [
                        $s->ingredient->name,
                        $s->ingredient->sku,
                        number_format((float) $s->quantity, 2) . ' ' . ($s->ingredient->baseUnit?->symbol ?? ''),
                        number_format((float) $s->ingredient->minimum_stock, 2),
                        number_format((float) $s->average_cost, 4),
                        number_format((float) $s->quantity * (float) $s->average_cost, 2),
                    ])->all();
                break;

            case 'purchases':
                $title = 'Purchase & Supplier Balances Report';
                $headers = ['Supplier', 'PO Count', 'PO Total (LKR)', 'Outstanding Balance (LKR)'];
                $rows = Supplier::withCount(['purchaseOrders' => fn ($q) => $q->whereIn('branch_id', $branchIds)->whereBetween('order_date', [$dateFrom->toDateString(), $dateTo->toDateString()])])
                    ->withSum(['purchaseOrders as po_total' => fn ($q) => $q->whereIn('branch_id', $branchIds)->whereBetween('order_date', [$dateFrom->toDateString(), $dateTo->toDateString()])], 'total_amount')
                    ->get()
                    ->map(fn ($s) => [$s->name, $s->purchase_orders_count, number_format((float) ($s->po_total ?? 0), 2), number_format((float) $s->outstanding_balance, 2)])
                    ->all();
                break;

            case 'expenses':
                $title = 'Expense Breakdown Report';
                $headers = ['Date', 'Ref #', 'Category', 'Title', 'Status', 'Amount (LKR)'];
                $rows = Expense::with('category')
                    ->whereIn('branch_id', $branchIds)
                    ->whereBetween('expense_date', [$dateFrom->toDateString(), $dateTo->toDateString()])
                    ->orderByDesc('expense_date')
                    ->get()
                    ->map(fn ($e) => [$e->expense_date->format('Y-m-d'), $e->expense_number, $e->category?->name ?? '', $e->title, ucfirst($e->status), number_format((float) $e->amount, 2)])
                    ->all();
                break;

            case 'pnl':
                $title = 'Profit & Loss Statement (Accrual Sales Basis / Recipe COGS)';
                $headers = ['Line Item', 'Amount (LKR)'];
                $rows = [
                    ['Gross Sales Revenue', number_format($totalSales, 2)],
                    ['Less: Refunds & Credit Notes', '(' . number_format($totalRefunds, 2) . ')'],
                    ['Less: Discounts Given (info)', number_format($totalDiscounts, 2)],
                    ['Taxes Collected (Pass-through info)', number_format($totalTax, 2)],
                    ['Service Charges Collected (info)', number_format($totalService, 2)],
                    ['Less: Cost of Goods Sold (Recipe Cost)', '(' . number_format($cogs, 2) . ')'],
                    ['Gross Profit', number_format($grossProfit, 2)],
                    ['Less: Approved Operating Expenses', '(' . number_format($expenses, 2) . ')'],
                    ['Net Operating Profit', number_format($netProfit, 2)],
                ];
                break;

            case 'kitchen':
                $title = 'Kitchen Preparation Performance';
                $headers = ['Station', 'Tickets Completed', 'Avg Prep Time (mins)'];
                $tickets = KitchenTicket::whereIn('branch_id', $branchIds)
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->whereNotNull('ready_at')
                    ->get()
                    ->groupBy('kitchen_station');
                $rows = $tickets->map(function ($group, $station) {
                    $avg = $group->avg(fn ($t) => $t->created_at->diffInMinutes($t->ready_at));
                    return [$station, $group->count(), number_format((float) $avg, 1)];
                })->values()->all();
                break;

            case 'refunds':
                $title = 'Refunds & Credit Notes Report';
                $headers = ['Credit Note #', 'Order #', 'Date', 'Method', 'Reason', 'Amount (LKR)'];
                $rows = Refund::with('order')->whereIn('branch_id', $branchIds)->whereBetween('refunded_at', [$dateFrom, $dateTo])->get()
                    ->map(fn ($r) => [$r->credit_note_number, $r->order?->order_number, $r->refunded_at->format('Y-m-d'), ucfirst($r->method), $r->reason, number_format((float) $r->amount, 2)])
                    ->all();
                break;

            default:
                $title = 'Daily Sales Report';
                $headers = ['Date', 'Orders', 'Discounts (LKR)', 'Tax (LKR)', 'Service Chg (LKR)', 'Grand Total (LKR)'];
                $rows = (clone $ordersQ)
                    ->selectRaw('DATE(created_at) as dt, COUNT(*) as cnt, SUM(item_discount_total + order_discount_amount) as disc, SUM(tax_amount) as tax, SUM(service_charge_amount) as sc, SUM(grand_total) as total')
                    ->groupBy('dt')
                    ->orderByDesc('dt')
                    ->get()
                    ->map(fn ($r) => [$r->dt, $r->cnt, number_format($r->disc, 2), number_format($r->tax, 2), number_format($r->sc, 2), number_format($r->total, 2)])
                    ->all();
                break;
        }

        return compact(
            'type', 'title', 'headers', 'rows', 'branches', 'branchFilter', 'dateFrom', 'dateTo',
            'totalSales', 'totalTax', 'totalService', 'totalDiscounts', 'totalRefunds',
            'totalOrders', 'cogs', 'expenses', 'grossProfit', 'netProfit'
        );
    }

    private function exportCsv(array $data)
    {
        $filename = "restaurant365-{$data['type']}-" . now()->format('Ymd') . '.csv';
        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [$data['title']]);
            fputcsv($out, ['Period', $data['dateFrom']->toDateString() . ' to ' . $data['dateTo']->toDateString()]);
            fputcsv($out, []);
            fputcsv($out, $data['headers']);
            foreach ($data['rows'] as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
