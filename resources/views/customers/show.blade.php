@extends('layouts.app')
@section('title', 'Customer: ' . $customer->name)
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="r365-card p-5">
        <h2 class="text-lg font-bold text-slate-900">{{ $customer->name }}</h2>
        <p class="text-xs text-slate-500">{{ $customer->phone }} • {{ $customer->email }}</p>
        <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
            <div class="rounded-lg bg-slate-50 p-3"><div class="text-slate-500">Tier</div><div class="mt-1 font-bold uppercase">{{ $customer->membership_level }}</div></div>
            <div class="rounded-lg bg-orange-50 p-3"><div class="text-orange-700">Loyalty Points</div><div class="mt-1 text-base font-bold text-orange-600">{{ number_format($customer->loyalty_points) }}</div></div>
        </div>
        @if(auth()->user()->hasPermission('customers.manage'))
            <form method="POST" action="{{ route('customers.loyalty', $customer) }}" class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                @csrf
                <div class="r365-label">Adjust Loyalty Points</div>
                <input type="number" name="points" placeholder="+100 or -50" required class="r365-input !text-xs">
                <input type="text" name="description" placeholder="Reason" required class="r365-input !text-xs">
                <button type="submit" class="r365-btn-primary w-full !text-xs">Apply Adjustment</button>
            </form>
        @endif
    </div>
    <div class="r365-card overflow-hidden lg:col-span-2">
        <div class="border-b border-slate-200 px-5 py-4"><h3 class="text-sm font-bold text-slate-900">Order History</h3></div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50"><tr><th class="r365-th">Order #</th><th class="r365-th">Type</th><th class="r365-th">Status</th><th class="r365-th text-right">Total</th><th class="r365-th">Date</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($customer->orders as $o)
                        <tr><td class="r365-td font-bold text-orange-600"><a href="{{ route('orders.show', $o) }}">{{ $o->order_number }}</a></td><td class="r365-td">{{ ucfirst($o->order_type) }}</td><td class="r365-td"><x-status-badge :status="$o->status" /></td><td class="r365-td text-right font-semibold tabular-nums">{{ money($o->grand_total) }}</td><td class="r365-td">{{ $o->created_at->format('Y-m-d') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
