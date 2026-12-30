@extends('layouts.public')
@section('title', 'Track Order')
@section('content')
<div class="mx-auto max-w-2xl px-4 py-12">
    <div class="r365-card p-6">
        <h1 class="text-xl font-bold text-slate-900">Track Your Order</h1>
        <form method="GET" action="{{ route('online.track') }}" class="mt-4 flex gap-2">
            <input name="order_number" value="{{ request('order_number') }}" placeholder="Enter Order # (e.g., ORD-...)" class="r365-input">
            <button type="submit" class="r365-btn-primary">Track</button>
        </form>

        @if(request()->filled('order_number') && !$order)
            <div class="mt-6 rounded-lg bg-rose-50 p-4 text-sm text-rose-700">No order found with number "{{ request('order_number') }}".</div>
        @endif

        @if($order)
            <div class="mt-6 border-t border-slate-200 pt-5">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-lg font-bold text-slate-900">{{ $order->order_number }}</div>
                        <div class="text-xs text-slate-500">{{ $order->branch?->name }} • {{ ucfirst(str_replace('_',' ',$order->order_type)) }}</div>
                    </div>
                    <x-status-badge :status="$order->status" />
                </div>

                @php
                    $steps = ['pending', 'accepted', 'preparing', 'ready', 'served', 'completed'];
                    $currentIdx = array_search($order->status, $steps, true);
                @endphp
                <div class="mt-5 grid grid-cols-6 gap-1 text-center text-[10px] font-bold uppercase">
                    @foreach($steps as $idx => $st)
                        <div class="rounded-lg py-2 {{ $currentIdx !== false && $idx <= $currentIdx ? 'bg-orange-500 text-white' : 'bg-slate-100 text-slate-400' }}">{{ $st }}</div>
                    @endforeach
                </div>

                <ul class="mt-5 divide-y divide-slate-100 text-sm">
                    @foreach($order->items as $it)
                        <li class="flex justify-between py-2"><span>{{ (int)$it->quantity }}× {{ $it->item_name }}</span><span class="font-semibold tabular-nums">{{ money($it->line_total) }}</span></li>
                    @endforeach
                </ul>
                <div class="mt-3 flex justify-between border-t border-slate-200 pt-3 text-base font-bold">
                    <span>Total</span><span class="text-orange-600 tabular-nums">{{ money($order->grand_total) }}</span>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
