@extends('layouts.app')
@section('title', 'Waiter Panel')
@section('content')
<div class="space-y-6">
    {{-- Ready / Active Orders --}}
    <div>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Live Service Orders ({{ $activeOrders->count() }})</h2>
            @if(auth()->user()->hasPermission('pos.access'))
                <a href="{{ route('pos.index') }}" class="r365-btn-primary !py-1.5 !text-xs">+ New Order</a>
            @endif
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($activeOrders as $o)
                <div class="r365-card flex flex-col justify-between p-4 {{ $o->status === 'ready' ? 'border-orange-400 ring-2 ring-orange-100' : '' }}">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="text-sm font-bold text-slate-900">{{ $o->table?->table_number ? 'Table ' . $o->table->table_number : ucfirst($o->order_type) }}</div>
                                <div class="text-xs text-slate-500">{{ $o->order_number }} • {{ $o->created_at->diffForHumans() }}</div>
                            </div>
                            <x-status-badge :status="$o->status" />
                        </div>
                        <ul class="mt-3 space-y-1 text-xs text-slate-700">
                            @foreach($o->items as $it)
                                <li class="flex justify-between">
                                    <span>{{ (int)$it->quantity }}× {{ $it->item_name }}</span>
                                    <span class="capitalize text-slate-400">{{ $it->status }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                        @if($o->status === 'ready')
                            <form method="POST" action="{{ route('waiter.orders.served', $o) }}" class="flex-1">@csrf
                                <button type="submit" class="r365-btn-primary w-full !bg-emerald-600 !py-1.5 !text-xs hover:!bg-emerald-700">Mark Served</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('orders.request-bill', $o) }}">@csrf
                            <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Request Bill</button>
                        </form>
                        <a href="{{ route('orders.show', $o) }}" class="r365-btn-secondary !py-1.5 !text-xs">Open</a>
                    </div>
                </div>
            @empty
                <div class="r365-card col-span-full py-10 text-center text-xs text-slate-500">No active dining orders right now.</div>
            @endforelse
        </div>
    </div>

    {{-- Dining Tables Quick View --}}
    @foreach($areas as $area)
        <div class="r365-card p-4">
            <h3 class="mb-3 text-sm font-bold text-slate-900">{{ $area->name }} <span class="text-xs font-normal text-slate-500">({{ $area->floor_level }})</span></h3>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-6">
                @foreach($area->tables as $t)
                    @php
                        $bg = match($t->status) {
                            'occupied' => 'border-rose-300 bg-rose-50',
                            'reserved' => 'border-sky-300 bg-sky-50',
                            'cleaning' => 'border-slate-300 bg-slate-100',
                            default => 'border-emerald-300 bg-emerald-50',
                        };
                    @endphp
                    <a href="{{ $t->activeOrder ? route('orders.show', $t->activeOrder) : (auth()->user()->hasPermission('pos.access') ? route('pos.index', ['table_id' => $t->id]) : route('tables.index')) }}"
                       class="flex flex-col items-center justify-center rounded-xl border p-3 text-center transition hover:shadow-sm {{ $bg }}">
                        <div class="text-base font-bold text-slate-900">{{ $t->table_number }}</div>
                        <div class="text-[11px] text-slate-600">{{ $t->capacity }} seats</div>
                        <div class="mt-1 text-[10px] font-bold uppercase text-slate-700">{{ $t->status }}</div>
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection
