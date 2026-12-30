@extends('layouts.app')
@section('title', 'Orders')
@section('content')
<form method="GET" class="r365-card mb-5 flex flex-wrap items-end gap-3 p-4">
    <div class="min-w-[180px] flex-1">
        <label class="r365-label">Search Order #</label>
        <input name="search" value="{{ request('search') }}" placeholder="ORD-..." class="r365-input">
    </div>
    <div>
        <label class="r365-label">Status</label>
        <select name="status" class="r365-input">
            <option value="">All</option>
            @foreach(['held','pending','accepted','preparing','ready','served','completed','cancelled'] as $st)
                <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="r365-label">Order Type</label>
        <select name="order_type" class="r365-input">
            <option value="">All</option>
            @foreach(['dine_in','takeaway','delivery','online'] as $tp)
                <option value="{{ $tp }}" @selected(request('order_type') === $tp)>{{ ucfirst(str_replace('_', ' ', $tp)) }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="r365-btn-primary">Filter</button>
    @if(auth()->user()->hasPermission('pos.access'))
        <a href="{{ route('pos.index') }}" class="r365-btn-secondary">+ POS Order</a>
    @endif
</form>

<div class="r365-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="r365-th">Order #</th>
                    <th class="r365-th">Type / Source</th>
                    <th class="r365-th">Table / Customer</th>
                    <th class="r365-th">Status</th>
                    <th class="r365-th">Payment</th>
                    <th class="r365-th text-right">Total</th>
                    <th class="r365-th text-right">Balance</th>
                    <th class="r365-th">Created</th>
                    <th class="r365-th text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($orders as $o)
                    <tr class="hover:bg-slate-50">
                        <td class="r365-td font-bold text-orange-600"><a href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a></td>
                        <td class="r365-td capitalize">{{ str_replace('_', ' ', $o->order_type) }} <span class="text-xs text-slate-400">({{ $o->order_source }})</span></td>
                        <td class="r365-td">{{ $o->table?->table_number ? 'Table ' . $o->table->table_number : ($o->customer?->name ?? 'Walk-in') }}</td>
                        <td class="r365-td"><x-status-badge :status="$o->status" /></td>
                        <td class="r365-td"><x-status-badge :status="$o->payment_status" /></td>
                        <td class="r365-td text-right font-semibold tabular-nums">{{ money($o->grand_total) }}</td>
                        <td class="r365-td text-right tabular-nums {{ $o->balance_due > 0 ? 'font-bold text-rose-600' : 'text-slate-400' }}">{{ money($o->balance_due) }}</td>
                        <td class="r365-td text-xs text-slate-500 whitespace-nowrap">{{ $o->created_at->format('M d, H:i') }}</td>
                        <td class="r365-td text-right whitespace-nowrap">
                            <a href="{{ route('orders.show', $o) }}" class="text-xs font-semibold text-orange-600 hover:underline">Manage →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-10 text-center text-sm text-slate-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 px-4 py-3">{{ $orders->links() }}</div>
</div>
@endsection
