@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="space-y-5">
    {{-- Page Title & Action Buttons --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Dashboard</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                {{ $activeBranchLabel }} • Operational overview for {{ $dateFrom->format('d M Y') }} – {{ $dateTo->format('d M Y') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 no-print">
            <a href="{{ request()->fullUrl() }}" class="r365-btn-secondary !py-1.5 !px-3 !text-xs">
                <i data-lucide="refresh-cw" class="h-3.5 w-3.5"></i> Refresh
            </a>
            <a href="{{ route('reports.index') }}" class="r365-btn-secondary !py-1.5 !px-3 !text-xs">
                <i data-lucide="file-down" class="h-3.5 w-3.5"></i> Export Reports
            </a>
            @if(auth()->user()->hasPermission('pos.access'))
                <a href="{{ route('pos.index') }}" class="r365-btn-primary !py-1.5 !px-3.5 !text-xs">
                    <i data-lucide="shopping-cart" class="h-3.5 w-3.5"></i> Open POS Screen →
                </a>
            @endif
        </div>
    </div>

    {{-- Top 4 KPI Cards (Featured Dark Hero Card + 3 White Cards) --}}
    @php
        $utilPct = $totalTables > 0 ? round((($activeTables + $reservedTables) / $totalTables) * 100, 1) : 0;
    @endphp
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            variant="dark"
            label="Total Restaurant Revenue"
            :value="money($totalRevenue)"
            icon="circle-dollar-sign"
            :sub="$completedOrders . ' completed orders • Today: ' . money($todaySales)"
        />
        <x-stat-card
            label="Available Tables"
            :value="$availableTables . ' / ' . $totalTables"
            icon="grid-3x3"
            color="emerald"
            :sub="$utilPct . '% floor utilization • ' . $cleaningTables . ' cleaning'"
        />
        <x-stat-card
            label="Active Kitchen Tickets"
            :value="$pendingKitchen"
            icon="clock"
            color="blue"
            :sub="$activeTables . ' occupied tables • ' . $readyKitchen . ' ready to serve'"
        />
        <x-stat-card
            label="Low Stock Alerts"
            :value="$lowStockItems->count()"
            icon="alert-triangle"
            color="rose"
            valueColor="rose"
            :sub="money($lowStockValue) . ' total stock valuation'"
        />
    </div>

    {{-- Compact Filter Strip with Live Inline Totals --}}
    <form method="GET" action="{{ route('dashboard') }}" class="r365-card flex flex-wrap items-end justify-between gap-4 px-4 py-3.5">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="r365-label">From Date</label>
                <input type="date" name="date_from" value="{{ $dateFrom->toDateString() }}" class="r365-input !w-auto !py-1.5 !text-xs">
            </div>
            <div>
                <label class="r365-label">To Date</label>
                <input type="date" name="date_to" value="{{ $dateTo->toDateString() }}" class="r365-input !w-auto !py-1.5 !text-xs">
            </div>
            @if(auth()->user()->isGlobalAdmin() || $branches->count() > 1)
                <div>
                    <label class="r365-label">Branch</label>
                    <select name="branch_id" class="r365-input !w-auto !py-1.5 !text-xs">
                        <option value="active" @selected($branchFilter === 'active')>Active Branch</option>
                        @if(auth()->user()->isGlobalAdmin())
                            <option value="all" @selected($branchFilter === 'all')>All Branches</option>
                        @endif
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((string)$branchFilter === (string)$b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="submit" class="r365-btn-primary !py-1.5 !px-3.5 !text-xs">Apply</button>
            <a href="{{ route('dashboard') }}" class="r365-btn-secondary !py-1.5 !px-3 !text-xs">Reset</a>
        </div>

        <div class="flex flex-wrap items-center gap-4 text-xs text-slate-600 tabular-nums">
            <span>Expenses: <strong class="text-slate-900">{{ money($totalExpenses) }}</strong></span>
            <span>Est. Profit: <strong class="{{ $estNetProfit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ money($estNetProfit) }}</strong></span>
            <span>Customers: <strong class="text-slate-900">{{ $totalCustomers }}</strong></span>
        </div>
    </form>

    {{-- Middle 3-Column Row: Paired Bar Chart + Today's Schedule + Quick Actions --}}
    <div class="grid gap-4 xl:grid-cols-12">
        {{-- Revenue vs Expenses Chart --}}
        <div class="r365-card min-w-0 p-5 xl:col-span-6">
            <div class="mb-4 flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Revenue Performance</h2>
                    <p class="text-xs text-slate-500">Revenue vs approved operating expenses (6 months)</p>
                </div>
                <span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-semibold text-slate-600">LKR</span>
            </div>
            <div class="relative h-64"><canvas id="revenueBarChart"></canvas></div>
        </div>

        {{-- Today's Schedule / Live Kitchen & Reservations --}}
        <div class="r365-card min-w-0 p-5 xl:col-span-3">
            <div class="mb-4 flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900">Today's Schedule</h2>
                <span class="text-[11px] font-medium text-slate-400">{{ $pendingKitchen }} active • {{ $todayReservations->count() }} res</span>
            </div>
            <div class="space-y-2.5">
                @foreach($activeTickets as $tk)
                    <a href="{{ route('kds.index') }}" class="flex items-start justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/60 px-3 py-2.5 transition hover:border-slate-300 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="truncate text-xs font-semibold text-slate-900">{{ $tk->table_label }} • {{ $tk->ticket_number }}</div>
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ $tk->kitchen_station }} • {{ $tk->created_at->format('H:i') }}</div>
                        </div>
                        <x-status-badge :status="$tk->status" />
                    </a>
                @endforeach

                @foreach($todayReservations as $res)
                    <a href="{{ route('reservations.index') }}" class="flex items-start justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/60 px-3 py-2.5 transition hover:border-slate-300 hover:bg-slate-50">
                        <div class="min-w-0">
                            <div class="truncate text-xs font-semibold text-slate-900">{{ $res->customer_name }} ({{ $res->guest_count }}p)</div>
                            <div class="mt-0.5 text-[11px] text-slate-500">{{ $res->table?->table_number ? 'Table ' . $res->table->table_number : 'TBA' }} • {{ substr($res->start_time, 0, 5) }}</div>
                        </div>
                        <x-status-badge :status="$res->status" />
                    </a>
                @endforeach

                @if($activeTickets->isEmpty() && $todayReservations->isEmpty())
                    <p class="py-10 text-center text-xs text-slate-400">No active tickets or reservations today.</p>
                @endif
            </div>
        </div>

        {{-- Quick Actions --}}
        <div class="r365-card min-w-0 p-5 xl:col-span-3">
            <h2 class="mb-3 text-sm font-bold text-slate-900">Quick Actions</h2>
            <div class="divide-y divide-slate-100">
                @foreach([
                    ['New POS Order', 'pos.index', 'plus', 'pos.access'],
                    ['Add Menu Item', 'menu.index', 'utensils', 'menu.view'],
                    ['Add Customer', 'customers.index', 'user-plus', 'customers.view'],
                    ['Kitchen Display', 'kds.index', 'chef-hat', 'kds.access'],
                    ['Tables & Floor', 'tables.index', 'grid-3x3', 'tables.view'],
                    ['View Invoices', 'billing.invoices', 'file-text', 'billing.view'],
                    ['Manage Inventory', 'inventory.index', 'boxes', 'inventory.view'],
                    ['Record Expense', 'expenses.index', 'wallet', 'expenses.view'],
                ] as [$lbl, $rName, $ic, $perm])
                    @if(auth()->user()->hasPermission($perm))
                        <a href="{{ route($rName) }}" class="group flex items-center justify-between py-2.5 text-[13px] font-medium text-slate-700 transition hover:text-slate-950">
                            <span class="flex items-center gap-2.5">
                                <i data-lucide="{{ $ic }}" class="h-4 w-4 text-slate-400 transition group-hover:text-slate-900"></i>
                                {{ $lbl }}
                            </span>
                            <i data-lucide="chevron-right" class="h-3.5 w-3.5 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-slate-600"></i>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    {{-- Bottom 2-Column Row: Recent Orders + Table Availability Summary --}}
    <div class="grid gap-4 xl:grid-cols-12">
        {{-- Recent Orders Table --}}
        <div class="r365-card min-w-0 overflow-hidden xl:col-span-8">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-bold text-slate-900">Recent Orders</h2>
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="r365-th">Order #</th>
                            <th class="r365-th">Customer</th>
                            <th class="r365-th">Table / Type</th>
                            <th class="r365-th">Created</th>
                            <th class="r365-th text-right">Total</th>
                            <th class="r365-th text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse($recentTransactions as $o)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="r365-td font-semibold text-slate-900 whitespace-nowrap">
                                    <a href="{{ route('orders.show', $o) }}" class="hover:underline">{{ $o->order_number }}</a>
                                </td>
                                <td class="r365-td text-slate-700">{{ $o->customer?->name ?? 'Walk-in Guest' }}</td>
                                <td class="r365-td">
                                    <div class="font-medium text-slate-800">{{ $o->table?->table_number ? 'Table ' . $o->table->table_number : ucfirst(str_replace('_', ' ', $o->order_type)) }}</div>
                                    <div class="text-[11px] uppercase text-slate-400">{{ $o->order_source }}</div>
                                </td>
                                <td class="r365-td text-xs text-slate-500 whitespace-nowrap">{{ $o->created_at->format('d M Y H:i') }}</td>
                                <td class="r365-td text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">{{ money($o->grand_total) }}</td>
                                <td class="r365-td text-right"><x-status-badge :status="$o->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-xs text-slate-400">No orders recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Table Availability Summary + Low Stock Snapshot --}}
        <div class="r365-card min-w-0 p-5 xl:col-span-4">
            <h2 class="mb-4 text-sm font-bold text-slate-900">Floor Availability Summary</h2>
            @php
                $tDenom = max(1, $totalTables);
                $bars = [
                    ['Available', $availableTables, 'bg-emerald-600'],
                    ['Reserved', $reservedTables, 'bg-indigo-500'],
                    ['Occupied', $activeTables, 'bg-gradient-to-r from-[#14143a] to-indigo-700'],
                    ['Cleaning', $cleaningTables, 'bg-amber-500'],
                ];
            @endphp
            <div class="space-y-4">
                @foreach($bars as [$bLbl, $bCnt, $bCls])
                    @php $pct = (int) round(($bCnt / $tDenom) * 100); @endphp
                    <div>
                        <div class="mb-1.5 flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-600">{{ $bLbl }}</span>
                            <span class="font-bold text-slate-900 tabular-nums">{{ $bCnt }} ({{ $pct }}%)</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $bCls }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 border-t border-slate-100 pt-4">
                <div class="mb-2.5 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-slate-800">Low-Stock Alerts</h3>
                    <a href="{{ route('inventory.index', ['filter' => 'low_stock']) }}" class="text-[11px] font-semibold text-indigo-600 hover:underline">Manage</a>
                </div>
                <div class="space-y-2 text-xs">
                    @forelse($lowStockItems->take(4) as $ls)
                        <div class="flex items-center justify-between">
                            <span class="truncate text-slate-700">{{ $ls->ingredient->name }}</span>
                            <span class="ml-2 shrink-0 font-semibold text-rose-600 tabular-nums">{{ number_format($ls->quantity, 0) }} {{ $ls->ingredient->baseUnit?->symbol }}</span>
                        </div>
                    @empty
                        <p class="text-emerald-600">All stock levels are healthy.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('revenueBarChart');
    if (ctx && window.Chart) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($monthLabels),
                datasets: [
                    {
                        label: 'Restaurant Revenue (LKR)',
                        data: @json($monthRevenue),
                        backgroundColor: '#312e81',
                        borderRadius: 6,
                        maxBarThickness: 36,
                    },
                    {
                        label: 'Expenses (LKR)',
                        data: @json($monthExpenses),
                        backgroundColor: '#c7d2fe',
                        borderRadius: 6,
                        maxBarThickness: 36,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 16, font: { size: 11 } }
                    }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false }, ticks: { font: { size: 10 }, color: '#64748b' } },
                    x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 }, color: '#475569' } }
                }
            }
        });
    }
});
</script>
@endpush
