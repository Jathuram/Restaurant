@extends('layouts.app')
@section('title', 'Tables & Floor Plan')
@section('content')
<div x-data="{ showAddTable: false, showAddArea: false, showMerge: false }" class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-stat-card label="Total Tables" :value="$counts['total']" icon="grid-3x3" color="slate" />
        <x-stat-card label="Available" :value="$counts['available']" icon="check-circle" color="emerald" />
        <x-stat-card label="Occupied" :value="$counts['occupied']" icon="users" color="rose" />
        <x-stat-card label="Reserved" :value="$counts['reserved']" icon="calendar-clock" color="sky" />
        <x-stat-card label="Cleaning" :value="$counts['cleaning']" icon="sparkles" color="amber" />
    </div>

    @if(auth()->user()->hasPermission('tables.manage'))
        <div class="flex flex-wrap justify-end gap-2">
            <button @click="showMerge = true" class="r365-btn-secondary !text-xs">Merge Tables</button>
            <button @click="showAddArea = true" class="r365-btn-secondary !text-xs">+ Dining Area</button>
            <button @click="showAddTable = true" class="r365-btn-primary !text-xs">+ Add Table</button>
        </div>
    @endif

    @foreach($areas as $area)
        <div class="r365-card p-5">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ $area->name }}</h2>
                    <p class="text-xs text-slate-500">{{ $area->floor_level }} • {{ $area->tables->count() }} tables</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                @foreach($area->tables as $t)
                    @php
                        $cls = match($t->status) {
                            'occupied' => 'border-rose-300 bg-rose-50',
                            'reserved' => 'border-sky-300 bg-sky-50',
                            'cleaning' => 'border-amber-300 bg-amber-50',
                            default => 'border-emerald-300 bg-emerald-50',
                        };
                        $mins = $t->occupancyMinutes();
                    @endphp
                    <div class="flex flex-col justify-between rounded-xl border-2 p-3.5 {{ $cls }}">
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="text-lg font-bold text-slate-900">{{ $t->table_number }}</span>
                                <x-status-badge :status="$t->status" />
                            </div>
                            <div class="mt-0.5 text-xs text-slate-600">{{ $t->name ?: ucfirst($t->shape) }} • {{ $t->capacity }} seats</div>
                            @if($t->activeOrder)
                                <div class="mt-2 rounded-lg bg-white/80 p-2 text-[11px]">
                                    <div class="font-bold text-slate-900">{{ $t->activeOrder->order_number }}</div>
                                    <div class="font-semibold text-orange-600">{{ money($t->activeOrder->grand_total) }}</div>
                                    @if($mins !== null)<div class="text-slate-500">{{ $mins }} mins occupied</div>@endif
                                </div>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            @if($t->activeOrder)
                                <a href="{{ route('orders.show', $t->activeOrder) }}" class="flex-1 rounded-md bg-slate-900 px-2 py-1 text-center text-[11px] font-semibold text-white">Order</a>
                            @elseif(auth()->user()->hasPermission('pos.access'))
                                <a href="{{ route('pos.index', ['table_id' => $t->id]) }}" class="flex-1 rounded-md bg-orange-500 px-2 py-1 text-center text-[11px] font-semibold text-white">POS</a>
                            @endif
                            <a href="{{ route('tables.qr', $t) }}" target="_blank" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700" title="QR Code">QR</a>
                            @if(auth()->user()->hasPermission('tables.manage') && !$t->activeOrder)
                                <form method="POST" action="{{ route('tables.status', $t) }}">@csrf
                                    <input type="hidden" name="status" value="{{ $t->status === 'cleaning' ? 'available' : 'cleaning' }}">
                                    <button type="submit" class="rounded-md border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-700">{{ $t->status === 'cleaning' ? 'Ready' : 'Clean' }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- Modals --}}
    <div x-show="showAddTable" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="showAddTable = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Add Table</h3>
            <form method="POST" action="{{ route('tables.store') }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="r365-label">Dining Area</label><select name="dining_area_id" required class="r365-input">@foreach($areas as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
                <div><label class="r365-label">Table Number</label><input name="table_number" required placeholder="T07" class="r365-input"></div>
                <div><label class="r365-label">Label / Name</label><input name="name" placeholder="Window Corner" class="r365-input"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="r365-label">Capacity</label><input type="number" name="capacity" value="4" min="1" required class="r365-input"></div>
                    <div><label class="r365-label">Shape</label><select name="shape" class="r365-input"><option value="square">Square</option><option value="round">Round</option><option value="rectangle">Rectangle</option></select></div>
                </div>
                <div class="flex justify-end gap-2"><button type="button" @click="showAddTable = false" class="r365-btn-secondary">Cancel</button><button type="submit" class="r365-btn-primary">Create Table</button></div>
            </form>
        </div>
    </div>

    <div x-show="showAddArea" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="showAddArea = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Add Dining Area</h3>
            <form method="POST" action="{{ route('tables.areas.store') }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="r365-label">Area Name</label><input name="name" required class="r365-input"></div>
                <div><label class="r365-label">Floor Level</label><input name="floor_level" value="Ground Floor" required class="r365-input"></div>
                <div class="flex justify-end gap-2"><button type="button" @click="showAddArea = false" class="r365-btn-secondary">Cancel</button><button type="submit" class="r365-btn-primary">Save</button></div>
            </form>
        </div>
    </div>

    <div x-show="showMerge" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="showMerge = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Merge Tables</h3>
            <form method="POST" action="{{ route('tables.merge') }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="r365-label">Primary Table</label><select name="primary_table_id" class="r365-input">@foreach($allTables as $t)<option value="{{ $t->id }}">{{ $t->table_number }}</option>@endforeach</select></div>
                <div><label class="r365-label">Merge Into Primary</label><select name="secondary_table_id" class="r365-input">@foreach($allTables as $t)<option value="{{ $t->id }}">{{ $t->table_number }}</option>@endforeach</select></div>
                <div class="flex justify-end gap-2"><button type="button" @click="showMerge = false" class="r365-btn-secondary">Cancel</button><button type="submit" class="r365-btn-primary">Merge</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
