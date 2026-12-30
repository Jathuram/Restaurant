@extends('layouts.app')
@section('title', 'Recipes & Food Costing')
@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Linked recipes automatically deduct ingredients once per order and update dish profit margins.</p>
        @if(auth()->user()->hasPermission('recipes.manage'))
            <form method="POST" action="{{ route('recipes.recalculate') }}">@csrf
                <button type="submit" class="r365-btn-secondary !text-xs">Recalculate All Costs</button>
            </form>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            @foreach($recipes as $r)
                @php
                    $sell = (float) ($r->menuItem?->base_price ?? 0);
                    $cost = (float) $r->total_cost;
                    $margin = $sell > 0 ? round((($sell - $cost) / $sell) * 100, 1) : 0;
                @endphp
                <div class="r365-card p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ $r->name }}</h3>
                            <p class="text-xs text-slate-500">{{ $r->menuItem?->name }} • Yield: {{ (float)$r->yield_quantity }} portion(s)</p>
                        </div>
                        <div class="text-right text-xs">
                            <div class="font-bold text-slate-900">Cost: {{ money($cost) }} / Sell: {{ money($sell) }}</div>
                            <div class="font-semibold {{ $margin >= 50 ? 'text-emerald-600' : 'text-amber-600' }}">Gross Margin: {{ $margin }}%</div>
                        </div>
                    </div>
                    <table class="mt-3 w-full text-xs">
                        <thead><tr class="border-b border-slate-200 text-slate-500"><th class="py-1.5 text-left">Ingredient</th><th class="py-1.5 text-right">Qty</th><th class="py-1.5 text-right">Cost</th><th class="py-1.5 text-right"></th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($r->ingredients as $ri)
                                <tr>
                                    <td class="py-1.5 font-medium text-slate-800">{{ $ri->ingredient?->name }}</td>
                                    <td class="py-1.5 text-right tabular-nums">{{ (float)$ri->quantity }} {{ $ri->unit?->symbol }}</td>
                                    <td class="py-1.5 text-right tabular-nums">{{ money($ri->computed_cost) }}</td>
                                    <td class="py-1.5 text-right">
                                        @if(auth()->user()->hasPermission('recipes.manage'))
                                            <form method="POST" action="{{ route('recipes.ingredients.destroy', [$r, $ri]) }}">@csrf @method('DELETE')
                                                <button class="text-rose-500 hover:underline">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if(auth()->user()->hasPermission('recipes.manage'))
                        <form method="POST" action="{{ route('recipes.ingredients.store', $r) }}" class="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                            @csrf
                            <select name="ingredient_id" class="r365-input !w-44 !py-1 !text-xs">@foreach($ingredients as $ing)<option value="{{ $ing->id }}">{{ $ing->name }}</option>@endforeach</select>
                            <input type="number" step="0.01" name="quantity" placeholder="Qty" required class="r365-input !w-20 !py-1 !text-xs">
                            <select name="unit_id" class="r365-input !w-24 !py-1 !text-xs">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->symbol }}</option>@endforeach</select>
                            <button type="submit" class="r365-btn-secondary !py-1 !text-xs">+ Add</button>
                        </form>
                    @endif
                </div>
            @endforeach
            <div>{{ $recipes->links() }}</div>
        </div>

        @if(auth()->user()->hasPermission('recipes.manage'))
            <div class="r365-card h-fit p-5">
                <h3 class="mb-3 text-sm font-bold text-slate-900">Create New Recipe</h3>
                <form method="POST" action="{{ route('recipes.store') }}" class="space-y-3">
                    @csrf
                    <div><label class="r365-label">Menu Item</label><select name="menu_item_id" class="r365-input">@foreach($menuItems as $mi)<option value="{{ $mi->id }}">{{ $mi->name }}</option>@endforeach</select></div>
                    <div><label class="r365-label">Recipe Name</label><input name="name" required placeholder="e.g., Chicken Biryani SOP" class="r365-input"></div>
                    <div><label class="r365-label">Yield Portions</label><input type="number" step="0.5" name="yield_quantity" value="1" required class="r365-input"></div>
                    <div><label class="r365-label">Prep Instructions</label><textarea name="instructions" rows="2" class="r365-input"></textarea></div>
                    <button type="submit" class="r365-btn-primary w-full">Create Recipe</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
