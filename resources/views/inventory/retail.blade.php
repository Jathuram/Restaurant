@extends('layouts.app')
@section('title', 'Packaged Beverages & Retail Stock Tracking')
@section('content')
<div x-data="{ showAdd: false, stockItem: null, editItem: null }" class="space-y-5">
    {{-- Page Heading --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <i data-lucide="cup-soda" class="h-5 w-5 text-rose-500"></i>
                <h2 class="text-xl font-bold tracking-tight text-slate-900">Packaged Beverages &amp; Retail Stock Tracking</h2>
            </div>
            <p class="mt-0.5 text-xs text-slate-500">
                Track discrete bottle, can, and retail drink units with real-time sales auto-deduction (cooked dishes use ingredient recipes).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('inventory.index') }}" class="r365-btn-secondary !text-xs">
                <i data-lucide="boxes" class="h-3.5 w-3.5"></i> Ingredient Inventory
            </a>
            @if(auth()->user()->hasPermission('inventory.manage'))
                <button type="button" @click="showAdd = true"
                        class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:from-indigo-700 hover:to-violet-700">
                    <i data-lucide="plus" class="h-4 w-4"></i> Add Beverage / Product
                </button>
            @endif
        </div>
    </div>

    {{-- 4 Vibrant Gradient KPI Cards (Matching Reference Image 2) --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center gap-4 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 p-5 text-white shadow-sm">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20">
                <i data-lucide="package" class="h-6 w-6"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-100">Tracked Beverages</div>
                <div class="mt-0.5 text-2xl font-extrabold tabular-nums">{{ $stats['tracked_count'] }} Products</div>
                <div class="text-xs text-indigo-100 tabular-nums">{{ number_format($stats['total_units'], 0) }} units in coolers</div>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-500 p-5 text-white shadow-sm">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20">
                <i data-lucide="check-circle-2" class="h-6 w-6"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-100">Healthy Stock</div>
                <div class="mt-0.5 text-2xl font-extrabold tabular-nums">{{ $stats['healthy_count'] }} Products</div>
                <div class="text-xs text-emerald-100">Above alert threshold</div>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-500 p-5 text-white shadow-sm">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20">
                <i data-lucide="alert-triangle" class="h-6 w-6"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-100">Low Stock Alerts</div>
                <div class="mt-0.5 text-2xl font-extrabold tabular-nums">{{ $stats['low_count'] }} Products</div>
                <div class="text-xs text-amber-100">Under alert threshold</div>
            </div>
        </div>

        <div class="flex items-center gap-4 rounded-2xl bg-gradient-to-br from-rose-500 to-pink-500 p-5 text-white shadow-sm">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20">
                <i data-lucide="x-circle" class="h-6 w-6"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[11px] font-bold uppercase tracking-wider text-rose-100">Sold Out</div>
                <div class="mt-0.5 text-2xl font-extrabold tabular-nums">{{ $stats['sold_out_count'] }} Products</div>
                <div class="text-xs text-rose-100">0 units remaining</div>
            </div>
        </div>
    </div>

    {{-- Filter Pill Bar --}}
    <div class="r365-card flex flex-wrap items-center justify-between gap-3 p-3.5">
        <div class="flex flex-wrap items-center gap-2">
            @foreach([
                ['tracked', "Packaged Beverages & Retail ({$stats['tracked_count']})", 'cup-soda', 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-sm'],
                ['healthy', "Healthy ({$stats['healthy_count']})", 'circle', 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'],
                ['low', "Low Stock ({$stats['low_count']})", 'alert-triangle', 'bg-amber-50 text-amber-700 ring-1 ring-amber-200'],
                ['sold_out', "Sold Out ({$stats['sold_out_count']})", 'circle', 'bg-rose-50 text-rose-700 ring-1 ring-rose-200'],
                ['all', "All Menu Items ({$stats['all_count']})", 'utensils', 'bg-slate-100 text-slate-700 ring-1 ring-slate-200'],
            ] as [$key, $lbl, $ic, $activeCls])
                <a href="{{ route('inventory.retail', ['filter' => $key, 'search' => $search]) }}"
                   class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-bold transition {{ $filter === $key ? $activeCls : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                    <span>{{ $lbl }}</span>
                </a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('inventory.retail') }}" class="flex gap-2">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input name="search" value="{{ $search }}" placeholder="Search product or SKU..." class="r365-input !w-48 !py-1.5 !text-xs">
            <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Search</button>
        </form>
    </div>

    {{-- Product Table --}}
    <div class="r365-card min-w-0 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="r365-th">Product / Item &amp; SKU</th>
                        <th class="r365-th">Category &amp; Type</th>
                        <th class="r365-th">Current Quantity</th>
                        <th class="r365-th">Alert Threshold</th>
                        <th class="r365-th">Stock Status</th>
                        <th class="r365-th">Track Stock</th>
                        <th class="r365-th text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($items as $item)
                        @php
                            $qty = (float) $item->stock_quantity;
                            $thr = (float) $item->low_stock_threshold;
                            $statusLabel = !$item->track_retail_stock
                                ? ['Not Tracked', 'bg-slate-100 text-slate-600', 'bg-slate-400']
                                : ($qty <= 0
                                    ? ['Out of Stock', 'bg-rose-50 text-rose-700', 'bg-rose-500']
                                    : ($qty <= $thr
                                        ? ['Low Stock', 'bg-amber-50 text-amber-700', 'bg-amber-500']
                                        : ['In Stock', 'bg-emerald-50 text-emerald-700', 'bg-emerald-500']));
                            $payload = [
                                'id' => $item->id,
                                'name' => $item->name,
                                'stock_quantity' => $qty,
                                'low_stock_threshold' => $thr,
                                'stock_unit' => $item->stock_unit ?: 'Units',
                                'base_price' => (float) $item->base_price,
                                'is_packaged_good' => (bool) $item->is_packaged_good,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="r365-td">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $item->image ?: '/images/menu/beverages.svg' }}" alt="{{ $item->name }}"
                                         class="h-11 w-11 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                    <div class="min-w-0">
                                        <div class="truncate font-bold text-slate-900">{{ $item->name }}</div>
                                        <div class="text-[11px] text-slate-500">Code: <span class="font-mono">{{ $item->sku }}</span> • {{ money($item->base_price) }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="r365-td">
                                <div class="inline-flex rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">{{ $item->category?->name }}</div>
                                <div class="mt-1 text-[11px] font-medium text-indigo-600">{{ $item->is_packaged_good ? 'Packaged Good' : 'Kitchen Dish' }}</div>
                            </td>
                            <td class="r365-td whitespace-nowrap">
                                <span class="text-sm font-extrabold tabular-nums {{ $qty <= 0 && $item->track_retail_stock ? 'text-rose-600' : 'text-slate-900' }}">{{ rtrim(rtrim(number_format($qty, 2), '0'), '.') }}</span>
                                <span class="ml-1 text-xs text-slate-500">{{ $item->stock_unit ?: 'Units' }}</span>
                            </td>
                            <td class="r365-td whitespace-nowrap text-xs font-medium text-slate-600">
                                ≤ {{ rtrim(rtrim(number_format($thr, 2), '0'), '.') }} {{ $item->stock_unit ?: 'Units' }}
                            </td>
                            <td class="r365-td whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $statusLabel[1] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $statusLabel[2] }}"></span>
                                    {{ $statusLabel[0] }}
                                </span>
                            </td>
                            <td class="r365-td whitespace-nowrap">
                                @if(auth()->user()->hasPermission('inventory.manage'))
                                    <form method="POST" action="{{ route('inventory.retail.toggle', $item) }}">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-bold transition {{ $item->track_retail_stock ? 'border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100' : 'border-slate-200 bg-slate-50 text-slate-500 hover:bg-slate-100' }}">
                                            <i data-lucide="package" class="h-3 w-3"></i>
                                            {{ $item->track_retail_stock ? 'Tracked' : 'Enable' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-500">{{ $item->track_retail_stock ? 'Tracked' : 'Off' }}</span>
                                @endif
                            </td>
                            <td class="r365-td whitespace-nowrap text-right">
                                @if(auth()->user()->hasPermission('inventory.manage'))
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" @click='stockItem = @json($payload)'
                                                class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-[11px] font-bold text-indigo-700 ring-1 ring-indigo-200 hover:bg-indigo-100">
                                            + Add Stock
                                        </button>
                                        <button type="button" @click='editItem = @json($payload)'
                                                class="inline-flex items-center gap-1 rounded-lg bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">
                                            <i data-lucide="pencil" class="h-3 w-3 text-amber-500"></i> Edit
                                        </button>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-sm text-slate-400">No products match this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add Beverage / Product Modal --}}
    <div x-show="showAdd" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="showAdd = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Add Packaged Beverage / Retail Product</h3>
            <form method="POST" action="{{ route('inventory.retail.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <div><label class="r365-label">Product Name</label><input name="name" required placeholder="e.g., Coca-Cola 330ml Can" class="r365-input"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="r365-label">Category</label>
                        <select name="category_id" required class="r365-input">
                            @foreach($categories as $c)<option value="{{ $c->id }}" @selected($c->slug === 'beverages')>{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="r365-label">SKU (optional)</label><input name="sku" placeholder="BEV-101" class="r365-input"></div>
                    <div><label class="r365-label">Selling Price (LKR)</label><input type="number" step="0.01" min="0" name="base_price" required class="r365-input"></div>
                    <div><label class="r365-label">Unit Label</label><input name="stock_unit" value="Bottles" required class="r365-input"></div>
                    <div><label class="r365-label">Opening Qty</label><input type="number" step="1" min="0" name="stock_quantity" value="24" required class="r365-input"></div>
                    <div><label class="r365-label">Alert Threshold</label><input type="number" step="1" min="0" name="low_stock_threshold" value="10" required class="r365-input"></div>
                </div>
                <div><label class="r365-label">Product Photo (optional)</label><input type="file" name="image" accept="image/*" class="r365-input !py-1.5 !text-xs"></div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showAdd = false" class="r365-btn-secondary">Cancel</button>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save Product</button>
                </div>
            </form>
        </div>
    </div>

    {{-- + Add Stock Modal --}}
    <div x-show="stockItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="stockItem = null" class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Restock Product</h3>
            <p class="mt-0.5 text-xs text-slate-500"><span class="font-semibold text-slate-800" x-text="stockItem?.name"></span> — Current: <strong x-text="stockItem?.stock_quantity + ' ' + stockItem?.stock_unit"></strong></p>
            <form method="POST" :action="`/inventory/retail/${stockItem?.id}/add-stock`" class="mt-4 space-y-3">
                @csrf
                <div><label class="r365-label">Quantity to Add</label><input type="number" step="1" min="1" name="quantity" value="12" required class="r365-input tabular-nums"></div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="stockItem = null" class="r365-btn-secondary">Cancel</button>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Add Stock</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Threshold / Qty Modal --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.outside="editItem = null" class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Edit Retail Stock Settings</h3>
            <p class="mt-0.5 text-xs font-semibold text-indigo-700" x-text="editItem?.name"></p>
            <form method="POST" :action="`/inventory/retail/${editItem?.id}`" class="mt-4 space-y-3">
                @csrf @method('PUT')
                <div><label class="r365-label">Current Quantity</label><input type="number" step="0.01" min="0" name="stock_quantity" x-model="editItem.stock_quantity" required class="r365-input tabular-nums"></div>
                <div><label class="r365-label">Alert Threshold</label><input type="number" step="0.01" min="0" name="low_stock_threshold" x-model="editItem.low_stock_threshold" required class="r365-input tabular-nums"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="r365-label">Unit</label><input name="stock_unit" x-model="editItem.stock_unit" required class="r365-input"></div>
                    <div><label class="r365-label">Price (LKR)</label><input type="number" step="0.01" min="0" name="base_price" x-model="editItem.base_price" required class="r365-input tabular-nums"></div>
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_packaged_good" value="1" x-model="editItem.is_packaged_good" class="rounded"> Packaged Good</label>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="editItem = null" class="r365-btn-secondary">Cancel</button>
                    <button type="submit" class="r365-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
