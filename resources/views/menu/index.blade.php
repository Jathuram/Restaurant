@extends('layouts.app')
@section('title', 'Menu Management')
@section('content')
<div x-data="menuManager()" class="space-y-5">
    {{-- Toolbar --}}
    <div class="r365-card flex flex-wrap items-center justify-between gap-3 p-4">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input name="search" value="{{ request('search') }}" placeholder="Search items or SKU..." class="r365-input !w-52">
            <select name="category_id" class="r365-input !w-44">
                <option value="">All Categories</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected((string)request('category_id') === (string)$c->id)>{{ $c->name }} ({{ $c->items_count }})</option>
                @endforeach
            </select>
            <button type="submit" class="r365-btn-secondary">Filter</button>
        </form>
        @if(auth()->user()->hasPermission('menu.manage'))
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="showAddCat = true" class="r365-btn-secondary !text-xs">+ Category</button>
                <button type="button" @click="showAddMod = true" class="r365-btn-secondary !text-xs">+ Modifier</button>
                <button type="button" @click="showAddItem = true" class="r365-btn-primary !text-xs">+ Menu Item</button>
            </div>
        @endif
    </div>

    {{-- Items Grid --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($items as $item)
            @php
                $eff = $item->effectivePrice($activeBranchId);
                $branchOverride = $item->branchSettings->firstWhere('branch_id', $activeBranchId);
                $cost = (float) $item->cost_price;
                $margin = $eff > 0 ? round((($eff - $cost) / $eff) * 100, 1) : 0;
                $isBranchAvail = $item->isAvailableForBranch($activeBranchId);
                $payload = [
                    'id' => $item->id,
                    'category_id' => $item->category_id,
                    'sku' => $item->sku,
                    'name' => $item->name,
                    'description' => $item->description,
                    'base_price' => (float) $item->base_price,
                    'cost_price' => (float) $item->cost_price,
                    'offer_price' => $item->offer_price !== null ? (float) $item->offer_price : '',
                    'tax_rate' => $item->tax_rate !== null ? (float) $item->tax_rate : '',
                    'kitchen_station' => $item->kitchen_station,
                    'prep_time_minutes' => $item->prep_time_minutes,
                    'is_veg' => (bool) $item->is_veg,
                    'is_spicy' => (bool) $item->is_spicy,
                    'is_combo' => (bool) $item->is_combo,
                    'is_featured' => (bool) $item->is_featured,
                    'is_available' => (bool) $item->is_available,
                    'is_online_visible' => (bool) $item->is_online_visible,
                    'modifier_ids' => $item->modifiers->pluck('id')->all(),
                    'branch_custom_price' => $branchOverride && $branchOverride->custom_price !== null ? (float) $branchOverride->custom_price : '',
                    'branch_available' => $branchOverride ? (bool) $branchOverride->is_available : true,
                    'branch_settings' => $item->branchSettings->keyBy('branch_id')->map(fn($bs) => [
                        'custom_price' => $bs->custom_price !== null ? (float) $bs->custom_price : '',
                        'is_available' => (bool) $bs->is_available,
                    ])->all(),
                    'combo_components' => $item->comboComponents->map(fn($cc) => [
                        'id' => $cc->id,
                        'component_menu_item_id' => $cc->component_menu_item_id,
                        'name' => $cc->component?->name ?? 'Item',
                        'unit_price' => (float) ($cc->component?->base_price ?? 0),
                        'quantity' => (int) $cc->quantity,
                    ])->values()->all(),
                    'variations' => $item->variations->map(fn($v) => [
                        'id' => $v->id, 'name' => $v->name, 'selling_price' => (float) $v->selling_price,
                    ])->values()->all(),
                ];
            @endphp
            <div class="r365-card flex flex-col overflow-hidden" data-menu-card="{{ $item->id }}">
                <div class="relative aspect-[4/3] bg-slate-100">
                    <img src="{{ $item->image ?: '/images/menu/rice.svg' }}" alt="{{ $item->name }}" class="h-full w-full object-cover">
                    <div class="absolute left-2 top-2 flex flex-wrap gap-1">
                        @if($item->is_veg)<span class="rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white">VEG</span>@endif
                        @if($item->is_spicy)<span class="rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">SPICY</span>@endif
                        @if($item->is_combo)<span class="rounded bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold text-white">COMBO ({{ $item->comboComponents->count() }})</span>@endif
                        @if($item->offer_price)<span class="rounded bg-orange-500 px-1.5 py-0.5 text-[10px] font-bold text-white">OFFER</span>@endif
                        @if($branchOverride && $branchOverride->custom_price !== null)<span class="rounded bg-slate-900 px-1.5 py-0.5 text-[10px] font-bold text-white">BRANCH PRICE</span>@endif
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-4">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">{{ $item->name }}</h3>
                        <span class="shrink-0 text-[10px] font-mono text-slate-400">{{ $item->sku }}</span>
                    </div>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $item->category?->name }} • {{ $item->kitchen_station }} • {{ $item->prep_time_minutes }}m</p>
                    <div class="mt-3 flex items-baseline justify-between gap-2">
                        <span class="text-base font-bold text-orange-600 tabular-nums">{{ money($eff) }}</span>
                        <span class="text-[11px] text-slate-500 tabular-nums">Cost: {{ money($cost) }} ({{ $margin }}%)</span>
                    </div>
                    @if($branchOverride && $branchOverride->custom_price !== null)
                        <div class="mt-0.5 text-[10px] text-slate-500">Base: {{ money($item->base_price) }} • Override active for current branch</div>
                    @endif
                    @if($item->variations->count())
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach($item->variations as $v)
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-600">{{ $v->name }}: {{ number_format($v->selling_price, 0) }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if($item->comboComponents->count())
                        <div class="mt-2 rounded-lg bg-indigo-50 px-2 py-1.5 text-[10px] text-indigo-800">
                            <strong>Includes:</strong> {{ $item->comboComponents->map(fn($c) => $c->quantity . '× ' . ($c->component?->name ?? 'Item'))->implode(', ') }}
                        </div>
                    @endif
                    <div class="mt-auto border-t border-slate-100 pt-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <x-status-badge :status="$isBranchAvail ? 'active' : 'inactive'" />
                            @if(!$isBranchAvail && $item->is_available)
                                <span class="text-[10px] font-semibold text-rose-600">Hidden in branch</span>
                            @endif
                        </div>
                        @if(auth()->user()->hasPermission('menu.manage'))
                            <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                <button type="button" @click='openEdit(@json($payload))'
                                        class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-orange-400 hover:text-orange-600">Edit</button>
                                <button type="button" @click='openBranchPricing(@json($payload))'
                                        class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-sky-400 hover:text-sky-700">Branches</button>
                                <button type="button" @click='openCombo(@json($payload))'
                                        class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-indigo-400 hover:text-indigo-700">Combo</button>
                                <form method="POST" action="{{ route('menu.items.destroy', $item) }}" onsubmit="return confirm('Delete this item?')" class="ml-auto">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-1.5 py-1 text-[11px] font-medium text-rose-600 hover:underline">Remove</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div>{{ $items->links() }}</div>

    {{-- Add Item Modal --}}
    <div x-show="showAddItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="showAddItem = false" class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Add New Menu Item</h3>
            <form method="POST" action="{{ route('menu.items.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="r365-label">Item Name</label><input name="name" required class="r365-input"></div>
                    <div>
                        <label class="r365-label">Category</label>
                        <select name="category_id" required class="r365-input">
                            @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="r365-label">Kitchen Station</label>
                        <select name="kitchen_station" class="r365-input">
                            @foreach($stations as $st)<option value="{{ $st }}">{{ $st }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="r365-label">Selling Price (LKR)</label><input type="number" step="0.01" min="0" name="base_price" required class="r365-input"></div>
                    <div><label class="r365-label">Cost Price (LKR)</label><input type="number" step="0.01" min="0" name="cost_price" value="0" class="r365-input"></div>
                    <div><label class="r365-label">SKU (optional)</label><input name="sku" placeholder="Auto-generated" class="r365-input"></div>
                    <div><label class="r365-label">Prep Time (mins)</label><input type="number" min="1" name="prep_time_minutes" value="15" class="r365-input"></div>
                    <div class="sm:col-span-2"><label class="r365-label">Image (optional)</label><input type="file" name="image" accept="image/*" class="r365-input !py-1.5 !text-xs"></div>
                </div>
                <div><label class="r365-label">Description</label><textarea name="description" rows="2" class="r365-input"></textarea></div>
                <div class="flex flex-wrap gap-4 text-xs">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_veg" value="1" class="rounded"> Vegetarian</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_spicy" value="1" class="rounded"> Spicy</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_combo" value="1" class="rounded"> Combo Meal</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1" class="rounded"> Featured</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_online_visible" value="1" checked class="rounded"> Show Online</label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showAddItem = false" class="r365-btn-secondary">Cancel</button>
                    <button type="submit" class="r365-btn-primary">Save Item</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Menu Item Modal --}}
    <div x-show="editItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="editItem = null" class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Edit Menu Item — <span class="text-orange-600" x-text="editItem?.name"></span></h3>
                <button type="button" @click="editItem = null" class="text-slate-400 hover:text-slate-700"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>
            <form method="POST" :action="`/menu/items/${editItem?.id}`" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <input type="hidden" name="modifier_ids_present" value="1">
                <input type="hidden" name="branch_pricing_present" value="1">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="r365-label">Item Name</label><input name="name" x-model="editItem.name" required class="r365-input"></div>
                    <div>
                        <label class="r365-label">Category</label>
                        <select name="category_id" x-model="editItem.category_id" required class="r365-input">
                            @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="r365-label">Kitchen Station</label>
                        <select name="kitchen_station" x-model="editItem.kitchen_station" class="r365-input">
                            @foreach($stations as $st)<option value="{{ $st }}">{{ $st }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="r365-label">SKU</label><input name="sku" x-model="editItem.sku" class="r365-input"></div>
                    <div><label class="r365-label">Prep Time (mins)</label><input type="number" min="1" name="prep_time_minutes" x-model="editItem.prep_time_minutes" class="r365-input"></div>
                    <div><label class="r365-label">Base Selling Price (LKR)</label><input type="number" step="0.01" min="0" name="base_price" x-model="editItem.base_price" required class="r365-input tabular-nums"></div>
                    <div><label class="r365-label">Cost Price (LKR)</label><input type="number" step="0.01" min="0" name="cost_price" x-model="editItem.cost_price" class="r365-input tabular-nums"></div>
                    <div><label class="r365-label">Offer Price (optional)</label><input type="number" step="0.01" min="0" name="offer_price" x-model="editItem.offer_price" placeholder="None" class="r365-input tabular-nums"></div>
                    <div><label class="r365-label">Tax Rate % (optional)</label><input type="number" step="0.01" min="0" max="100" name="tax_rate" x-model="editItem.tax_rate" placeholder="Default" class="r365-input tabular-nums"></div>
                </div>

                {{-- Active Branch Quick Override --}}
                <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-3.5">
                    <div class="mb-2 text-xs font-bold text-sky-900">Active Branch Override (Price &amp; Availability)</div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:items-end">
                        <div>
                            <label class="r365-label">Branch Custom Price (leave blank for base)</label>
                            <input type="number" step="0.01" min="0" name="branch_custom_price" x-model="editItem.branch_custom_price" placeholder="Use base price" class="r365-input tabular-nums">
                        </div>
                        <label class="flex items-center gap-2 pb-2 text-xs font-semibold text-slate-800">
                            <input type="checkbox" name="branch_available" value="1" x-model="editItem.branch_available" class="rounded text-orange-500">
                            Available in active branch
                        </label>
                    </div>
                </div>

                <div><label class="r365-label">Description</label><textarea name="description" x-model="editItem.description" rows="2" class="r365-input"></textarea></div>
                <div><label class="r365-label">Replace Image (optional)</label><input type="file" name="image" accept="image/*" class="r365-input !py-1.5 !text-xs"></div>

                @if($modifiers->count())
                    <div>
                        <div class="r365-label">Assigned Modifiers / Add-ons</div>
                        <div class="grid grid-cols-2 gap-1.5 rounded-lg border border-slate-200 bg-slate-50 p-2.5 text-xs sm:grid-cols-3">
                            @foreach($modifiers as $mod)
                                <label class="flex items-center gap-1.5">
                                    <input type="checkbox" name="modifier_ids[]" value="{{ $mod->id }}" :checked="(editItem?.modifier_ids || []).includes({{ $mod->id }})" class="rounded text-orange-500">
                                    <span class="truncate">{{ $mod->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-wrap gap-4 text-xs">
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_available" value="1" x-model="editItem.is_available" class="rounded text-orange-500"> Globally Available</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_online_visible" value="1" x-model="editItem.is_online_visible" class="rounded text-orange-500"> Show Online</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_veg" value="1" x-model="editItem.is_veg" class="rounded text-orange-500"> Vegetarian</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_spicy" value="1" x-model="editItem.is_spicy" class="rounded text-orange-500"> Spicy</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_combo" value="1" x-model="editItem.is_combo" class="rounded text-orange-500"> Combo Meal</label>
                    <label class="flex items-center gap-1.5"><input type="checkbox" name="is_featured" value="1" x-model="editItem.is_featured" class="rounded text-orange-500"> Featured</label>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" @click="editItem = null" class="r365-btn-secondary">Cancel</button>
                    <button type="submit" class="r365-btn-primary">Update Menu Item</button>
                </div>
            </form>

            {{-- Add Variation Inline --}}
            <form method="POST" :action="`/menu/items/${editItem?.id}/variations`" class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                @csrf
                <div class="mb-2 text-xs font-bold text-slate-700">Add Portion / Size Variation</div>
                <div class="flex flex-wrap gap-2">
                    <input name="name" required placeholder="e.g., Large, Family" class="r365-input !w-40 !py-1.5 !text-xs">
                    <input type="number" step="0.01" min="0" name="selling_price" required placeholder="Selling Price (LKR)" class="r365-input !w-40 !py-1.5 !text-xs">
                    <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">+ Add Variation</button>
                </div>
                <div x-show="editItem?.variations?.length" class="mt-2 flex flex-wrap gap-1.5">
                    <template x-for="v in (editItem?.variations || [])" :key="v.id">
                        <span class="rounded bg-white px-2 py-0.5 text-[11px] font-medium text-slate-700 ring-1 ring-slate-200" x-text="v.name + ': LKR ' + Number(v.selling_price).toLocaleString()"></span>
                    </template>
                </div>
            </form>
        </div>
    </div>

    {{-- Branch Pricing & Availability Modal --}}
    <div x-show="branchItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="branchItem = null" class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Branch Pricing &amp; Availability</h3>
                    <p class="text-xs text-slate-500"><span x-text="branchItem?.name"></span> — Base price: <span class="font-semibold" x-text="window.formatLkr(branchItem?.base_price)"></span></p>
                </div>
                <button type="button" @click="branchItem = null" class="text-slate-400 hover:text-slate-700"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>
            <form method="POST" :action="`/menu/items/${branchItem?.id}/branch-pricing`" class="mt-4 space-y-3">
                @csrf
                <div class="divide-y divide-slate-200 rounded-xl border border-slate-200">
                    @foreach($branches as $b)
                        <div class="grid grid-cols-1 gap-2 p-3 sm:grid-cols-12 sm:items-center">
                            <div class="sm:col-span-5">
                                <div class="text-sm font-bold text-slate-900">{{ $b->name }}</div>
                                <div class="text-[11px] font-mono text-slate-500">{{ $b->code }}</div>
                            </div>
                            <div class="sm:col-span-4">
                                <input type="number" step="0.01" min="0" name="branches[{{ $b->id }}][custom_price]"
                                       :value="branchItem?.branch_settings?.[{{ $b->id }}]?.custom_price ?? ''"
                                       placeholder="Use base price" class="r365-input !py-1.5 !text-xs tabular-nums">
                            </div>
                            <div class="sm:col-span-3 sm:text-right">
                                <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                    <input type="checkbox" name="branches[{{ $b->id }}][is_available]" value="1"
                                           :checked="branchItem?.branch_settings?.[{{ $b->id }}]?.is_available ?? true"
                                           class="rounded text-orange-500">
                                    Available
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="text-[11px] text-slate-500">Leave custom price blank to inherit the global base price.</p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="branchItem = null" class="r365-btn-secondary">Cancel</button>
                    <button type="submit" class="r365-btn-primary">Save Branch Pricing</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Combo Meal Component Builder Modal --}}
    <div x-show="comboItem" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="comboItem = null" class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Combo Meal Builder</h3>
                    <p class="text-xs text-slate-500"><span class="font-semibold text-indigo-700" x-text="comboItem?.name"></span> — Combo Price: <strong x-text="window.formatLkr(comboItem?.base_price)"></strong></p>
                </div>
                <button type="button" @click="comboItem = null" class="text-slate-400 hover:text-slate-700"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>

            <div class="mt-4 rounded-xl border border-indigo-200 bg-indigo-50/70 p-3 text-xs">
                <div class="flex justify-between"><span>Sum of Components:</span><strong class="tabular-nums" x-text="window.formatLkr(comboComponentTotal)"></strong></div>
                <div class="mt-1 flex justify-between"><span>Combo Selling Price:</span><strong class="tabular-nums" x-text="window.formatLkr(comboItem?.base_price)"></strong></div>
                <div class="mt-1 flex justify-between border-t border-indigo-200 pt-1">
                    <span>Customer Savings:</span>
                    <strong :class="comboSavings >= 0 ? 'text-emerald-700' : 'text-rose-600'" class="tabular-nums" x-text="window.formatLkr(comboSavings)"></strong>
                </div>
            </div>

            {{-- Existing components --}}
            <div class="mt-4 space-y-2">
                <div class="r365-label">Current Combo Components</div>
                <template x-if="!comboItem?.combo_components?.length">
                    <p class="rounded-lg border border-dashed border-slate-300 py-4 text-center text-xs text-slate-500">No components yet. Add menu items below to turn this into a combo meal.</p>
                </template>
                <template x-for="cc in (comboItem?.combo_components || [])" :key="cc.id">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 p-2.5 text-xs">
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-900" x-text="cc.name"></div>
                            <div class="text-slate-500" x-text="window.formatLkr(cc.unit_price) + ' each'"></div>
                        </div>
                        <form method="POST" :action="`/menu/items/${comboItem?.id}/combos/${cc.id}`" class="flex items-center gap-1.5">
                            @csrf @method('PUT')
                            <input type="number" name="quantity" min="1" max="50" :value="cc.quantity" class="r365-input !w-16 !py-1 !text-xs text-center tabular-nums">
                            <button type="submit" class="r365-btn-secondary !py-1 !px-2 !text-[11px]">Update</button>
                        </form>
                        <form method="POST" :action="`/menu/items/${comboItem?.id}/combos/${cc.id}`">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-1.5 py-1 text-[11px] font-semibold text-rose-600 hover:underline">Remove</button>
                        </form>
                    </div>
                </template>
            </div>

            {{-- Add component --}}
            <form method="POST" :action="`/menu/items/${comboItem?.id}/combos`" class="mt-4 border-t border-slate-200 pt-4 space-y-3">
                @csrf
                <div class="r365-label">Add Component Item</div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-12">
                    <select name="component_menu_item_id" required class="r365-input !text-xs sm:col-span-7">
                        @foreach($allItems as $ai)
                            <option value="{{ $ai->id }}">{{ $ai->name }} ({{ money($ai->base_price) }})</option>
                        @endforeach
                    </select>
                    <input type="number" name="quantity" min="1" max="50" value="1" required class="r365-input !text-xs sm:col-span-2">
                    <button type="submit" class="r365-btn-primary !text-xs sm:col-span-3">Add</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Add Category Modal --}}
    <div x-show="showAddCat" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="showAddCat = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Add Menu Category</h3>
            <form method="POST" action="{{ route('menu.categories.store') }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="r365-label">Name</label><input name="name" required class="r365-input"></div>
                <div>
                    <label class="r365-label">Default Kitchen Station</label>
                    <select name="kitchen_station" class="r365-input">
                        @foreach($stations as $st)<option value="{{ $st }}">{{ $st }}</option>@endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2"><button type="button" @click="showAddCat = false" class="r365-btn-secondary">Cancel</button><button type="submit" class="r365-btn-primary">Save</button></div>
            </form>
        </div>
    </div>

    {{-- Add Modifier Modal --}}
    <div x-show="showAddMod" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
        <div @click.outside="showAddMod = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-base font-bold text-slate-900">Add Modifier / Add-on</h3>
            <form method="POST" action="{{ route('menu.modifiers.store') }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="r365-label">Name</label><input name="name" required class="r365-input"></div>
                <div><label class="r365-label">Group</label><input name="group_name" value="Add-ons" required class="r365-input"></div>
                <div><label class="r365-label">Extra Price (LKR)</label><input type="number" step="0.01" min="0" name="price" value="0" required class="r365-input"></div>
                <div class="flex justify-end gap-2"><button type="button" @click="showAddMod = false" class="r365-btn-secondary">Cancel</button><button type="submit" class="r365-btn-primary">Save</button></div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function menuManager() {
    return {
        showAddItem: false,
        showAddCat: false,
        showAddMod: false,
        editItem: null,
        branchItem: null,
        comboItem: null,
        openEdit(payload) {
            this.editItem = JSON.parse(JSON.stringify(payload));
            this.$nextTick(() => window.refreshIcons());
        },
        openBranchPricing(payload) {
            this.branchItem = JSON.parse(JSON.stringify(payload));
            this.$nextTick(() => window.refreshIcons());
        },
        openCombo(payload) {
            this.comboItem = JSON.parse(JSON.stringify(payload));
            this.$nextTick(() => window.refreshIcons());
        },
        get comboComponentTotal() {
            if (!this.comboItem?.combo_components) return 0;
            return this.comboItem.combo_components.reduce((s, c) => s + (Number(c.unit_price) * Number(c.quantity)), 0);
        },
        get comboSavings() {
            return this.comboComponentTotal - Number(this.comboItem?.base_price || 0);
        }
    };
}
</script>
@endpush
