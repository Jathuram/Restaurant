@extends('layouts.app')
@section('title', 'Inventory & Ingredients')
@section('content')
<div x-data="{ showAdd: false, showAdjust: false, adjIngId: '', adjName: '', adjUnitId: '' }" class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Stock Valuation" :value="money($totalValuation)" icon="coins" color="emerald" sub="Branch weighted avg cost" />
        <x-stat-card label="Low Stock Alerts" :value="$lowStockCount" icon="alert-triangle" color="rose" sub="At or below minimum" />
        <x-stat-card label="Expiring (14 Days)" :value="$expiringBatches->count()" icon="clock" color="amber" sub="Active batches" />
        <x-stat-card label="Tracked Units" :value="$units->count()" icon="scale" color="sky" :sub="$conversions->count() . ' conversion rules'" />
    </div>

    <div class="r365-card flex flex-wrap items-center justify-between gap-3 p-4">
        <form method="GET" class="flex flex-wrap gap-2">
            <input name="search" value="{{ request('search') }}" placeholder="Search ingredient or SKU..." class="r365-input !w-52">
            <select name="category_id" class="r365-input !w-44">
                <option value="">All Categories</option>
                @foreach($categories as $c)<option value="{{ $c->id }}" @selected((string)request('category_id') === (string)$c->id)>{{ $c->name }}</option>@endforeach
            </select>
            <select name="filter" class="r365-input !w-36">
                <option value="">All Stock</option>
                <option value="low_stock" @selected(request('filter') === 'low_stock')>Low Stock Only</option>
            </select>
            <button type="submit" class="r365-btn-secondary">Filter</button>
        </form>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('inventory.retail') }}" class="r365-btn-secondary !text-xs">
                <i data-lucide="cup-soda" class="h-3.5 w-3.5 text-indigo-600"></i> Retail &amp; Beverages
            </a>
            @if(auth()->user()->hasPermission('inventory.manage'))
                <button @click="showAdjust = true" class="r365-btn-secondary !text-xs">Stock Adjust / Wastage</button>
                <button @click="showAdd = true" class="r365-btn-primary !text-xs">+ Add Ingredient</button>
            @endif
        </div>
    </div>

    <div class="r365-card min-w-0 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="r365-th">Ingredient</th>
                        <th class="r365-th">Category</th>
                        <th class="r365-th text-right">On Hand</th>
                        <th class="r365-th text-right">Min Stock</th>
                        <th class="r365-th text-right">Unit Cost</th>
                        <th class="r365-th text-right">Value</th>
                        <th class="r365-th">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($ingredients as $ing)
                        @php
                            $st = $ing->stocks->first();
                            $qty = (float) ($st?->quantity ?? 0);
                            $avgCost = (float) ($st?->average_cost ?? $ing->unit_cost);
                            $low = $qty <= (float) $ing->minimum_stock;
                        @endphp
                        <tr class="hover:bg-slate-50 {{ $low ? 'bg-rose-50/30' : '' }}">
                            <td class="r365-td">
                                <div class="font-bold text-slate-900">{{ $ing->name }}</div>
                                <div class="text-[11px] font-mono text-slate-400">{{ $ing->sku }}</div>
                            </td>
                            <td class="r365-td text-xs text-slate-600">{{ $ing->category?->name }}</td>
                            <td class="r365-td text-right font-bold tabular-nums {{ $low ? 'text-rose-600' : 'text-slate-900' }}">{{ number_format($qty, 2) }} {{ $ing->baseUnit?->symbol }}</td>
                            <td class="r365-td text-right text-xs text-slate-500 tabular-nums">{{ number_format($ing->minimum_stock, 2) }} {{ $ing->baseUnit?->symbol }}</td>
                            <td class="r365-td text-right text-xs tabular-nums">{{ number_format($avgCost, 4) }}</td>
                            <td class="r365-td text-right font-semibold tabular-nums">{{ money($qty * $avgCost) }}</td>
                            <td class="r365-td relative">
                                <x-status-badge :status="$low ? 'cancelled' : 'active'" />
                                <span class="sr-only">{{ $low ? 'Low Stock' : 'OK' }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $ingredients->links() }}</div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Movement Ledger --}}
        <div class="r365-card min-w-0 overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-3"><h3 class="text-sm font-bold text-slate-900">Inventory Movement Ledger</h3></div>
            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 px-4 text-xs sm:px-5">
                @foreach($movements as $m)
                    <div class="flex flex-wrap items-start justify-between gap-2 py-2.5">
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-800">{{ $m->ingredient?->name }} <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium uppercase">{{ str_replace('_', ' ', $m->type) }}</span></div>
                            <div class="break-words text-slate-500">{{ $m->notes }} • {{ $m->created_at?->format('M d, H:i') }}</div>
                        </div>
                        <span class="shrink-0 font-bold tabular-nums {{ $m->quantity >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $m->quantity >= 0 ? '+' : '' }}{{ number_format($m->quantity, 2) }} {{ $m->ingredient?->baseUnit?->symbol }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Expiring Batches & Unit Conversions --}}
        <div class="min-w-0 space-y-4">
            <div class="r365-card p-5">
                <h3 class="mb-3 text-sm font-bold text-slate-900">Expiring Batches</h3>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($expiringBatches as $b)
                        <div class="flex justify-between py-2">
                            <div><span class="font-bold">{{ $b->ingredient?->name }}</span> ({{ $b->batch_number }})</div>
                            <div class="font-semibold text-amber-700">{{ $b->expiry_date?->format('Y-m-d') }} • {{ number_format($b->quantity_remaining, 1) }} {{ $b->ingredient?->baseUnit?->symbol }}</div>
                        </div>
                    @empty
                        <div class="py-4 text-slate-400">No batches expiring within 14 days.</div>
                    @endforelse
                </div>
            </div>
            <div class="r365-card p-5">
                <h3 class="mb-2 text-sm font-bold text-slate-900">Configured Unit Conversions</h3>
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach($conversions as $conv)
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-700">1 {{ $conv->fromUnit?->symbol }} = {{ (float)$conv->factor }} {{ $conv->toUnit?->symbol }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Add Ingredient Modal --}}
    <div x-show="showAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="showAdd = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Register Ingredient</h3>
            <form method="POST" action="{{ route('inventory.ingredients.store') }}" class="mt-4 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="r365-label">SKU</label><input name="sku" required placeholder="ING-041" class="r365-input"></div>
                    <div><label class="r365-label">Name</label><input name="name" required class="r365-input"></div>
                    <div><label class="r365-label">Category</label><select name="category_id" class="r365-input">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div><label class="r365-label">Base Unit</label><select name="base_unit_id" class="r365-input">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->symbol }})</option>@endforeach</select></div>
                    <div><label class="r365-label">Unit Cost (LKR)</label><input type="number" step="0.0001" name="unit_cost" required class="r365-input"></div>
                    <div><label class="r365-label">Min Stock Alert</label><input type="number" step="0.01" name="minimum_stock" value="100" required class="r365-input"></div>
                    <div class="col-span-2"><label class="r365-label">Opening Stock</label><input type="number" step="0.01" name="opening_stock" value="0" class="r365-input"></div>
                </div>
                <div class="flex justify-end gap-2"><button type="button" @click="showAdd = false" class="r365-btn-secondary">Cancel</button><button type="submit" class="r365-btn-primary">Save</button></div>
            </form>
        </div>
    </div>

    {{-- Adjust / Wastage Modal --}}
    <div x-show="showAdjust" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="showAdjust = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Stock Adjustment / Wastage</h3>
            <form method="POST" action="{{ route('inventory.adjust') }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="r365-label">Ingredient</label><select name="ingredient_id" class="r365-input">@foreach($ingredients as $ing)<option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->baseUnit?->symbol }})</option>@endforeach</select></div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="r365-label">Movement Type</label>
                        <select name="type" class="r365-input">
                            <option value="adjustment_in">Adjustment In (+)</option>
                            <option value="adjustment_out">Adjustment Out (-)</option>
                            <option value="wastage">Wastage (-)</option>
                            <option value="damaged">Damaged (-)</option>
                            <option value="expired">Expired (-)</option>
                            <option value="opening">Opening Stock (+)</option>
                        </select>
                    </div>
                    <div><label class="r365-label">Unit</label><select name="unit_id" class="r365-input">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->symbol }}</option>@endforeach</select></div>
                </div>
                <div><label class="r365-label">Quantity</label><input type="number" step="0.01" name="quantity" required class="r365-input"></div>
                <div><label class="r365-label">Expiry Date (optional)</label><input type="date" name="expiry_date" class="r365-input"></div>
                <div><label class="r365-label">Notes / Reason</label><input name="notes" placeholder="Reason for adjustment" class="r365-input"></div>
                <div class="flex justify-end gap-2"><button type="button" @click="showAdjust = false" class="r365-btn-secondary">Cancel</button><button type="submit" class="r365-btn-primary">Record</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
