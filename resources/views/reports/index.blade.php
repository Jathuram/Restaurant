@extends('layouts.app')
@section('title', 'Reports & Analytics')
@section('content')
<div class="space-y-6">
    <form method="GET" class="r365-card flex flex-wrap items-end gap-3 p-4 no-print">
        <div>
            <label class="r365-label">Report Type</label>
            <select name="type" class="r365-input !w-60">
                @foreach([
                    'sales_summary' => 'Daily Sales Summary',
                    'by_item' => 'Sales by Menu Item',
                    'by_category' => 'Sales by Category',
                    'by_payment' => 'Sales by Payment Method',
                    'by_order_type' => 'Sales by Order Type',
                    'by_branch' => 'Branch Performance',
                    'by_staff' => 'Waiter & Cashier Performance',
                    'inventory' => 'Inventory Valuation',
                    'purchases' => 'Purchases & Supplier Balances',
                    'expenses' => 'Expense Report',
                    'pnl' => 'Profit & Loss Statement',
                    'refunds' => 'Refunds & Credit Notes',
                    'kitchen' => 'Kitchen Prep Performance',
                ] as $k => $v)
                    <option value="{{ $k }}" @selected($type === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="r365-label">From</label><input type="date" name="date_from" value="{{ $dateFrom->toDateString() }}" class="r365-input !w-auto"></div>
        <div><label class="r365-label">To</label><input type="date" name="date_to" value="{{ $dateTo->toDateString() }}" class="r365-input !w-auto"></div>
        @if(auth()->user()->isGlobalAdmin())
            <div>
                <label class="r365-label">Branch</label>
                <select name="branch_id" class="r365-input !w-auto">
                    <option value="active" @selected($branchFilter==='active')>Active Branch</option>
                    <option value="all" @selected($branchFilter==='all')>All Branches</option>
                    @foreach($branches as $b)<option value="{{ $b->id }}" @selected((string)$branchFilter===(string)$b->id)>{{ $b->name }}</option>@endforeach
                </select>
            </div>
        @endif
        <button type="submit" class="r365-btn-primary">Generate</button>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="r365-btn-secondary">CSV</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="r365-btn-secondary">PDF</a>
        <button type="button" onclick="window.print()" class="r365-btn-secondary">Print</button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Gross Sales" :value="money($totalSales)" icon="trending-up" color="orange" :sub="$totalOrders . ' orders'" />
        <x-stat-card label="Recipe COGS" :value="money($cogs)" icon="boxes" color="amber" sub="Est. food cost" />
        <x-stat-card label="Approved Expenses" :value="money($expenses)" icon="wallet" color="rose" />
        <x-stat-card label="Net Operating Profit" :value="money($netProfit)" icon="dollar-sign" color="emerald" sub="Gross Profit less Expenses" />
    </div>

    <div class="r365-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-bold text-slate-900">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-slate-500">Period: {{ $dateFrom->toDateString() }} to {{ $dateTo->toDateString() }} • Accounting basis: Accrual order recognition for sales; recipe unit cost for COGS.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>@foreach($headers as $h)<th class="r365-th">{{ $h }}</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50">@foreach($row as $cell)<td class="r365-td tabular-nums">{{ $cell }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($headers) }}" class="py-10 text-center text-sm text-slate-500">No data available for this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
