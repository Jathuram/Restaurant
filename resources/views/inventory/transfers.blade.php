@extends('layouts.app')
@section('title', 'Branch Stock Transfers')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="r365-card min-w-0 overflow-hidden lg:col-span-2">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Stock Transfers</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th class="r365-th">Transfer #</th><th class="r365-th">Route</th><th class="r365-th">Items</th><th class="r365-th">Status</th><th class="r365-th text-right">Action</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transfers as $tr)
                        <tr>
                            <td class="r365-td font-bold">{{ $tr->transfer_number }}</td>
                            <td class="r365-td text-xs">{{ $tr->fromBranch?->name }} → {{ $tr->toBranch?->name }}</td>
                            <td class="r365-td text-xs">@foreach($tr->items as $it){{ $it->ingredient?->name }} ({{ (float)$it->quantity }} {{ $it->unit?->symbol }})<br>@endforeach</td>
                            <td class="r365-td"><x-status-badge :status="$tr->status" /></td>
                            <td class="r365-td text-right">
                                @if($tr->status === 'dispatched' && auth()->user()->hasPermission('inventory.manage'))
                                    <form method="POST" action="{{ route('transfers.receive', $tr) }}">@csrf
                                        <button type="submit" class="r365-btn-primary !py-1 !px-2.5 !text-xs">Receive</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500">No stock transfers yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if(auth()->user()->hasPermission('inventory.manage'))
        <div class="r365-card h-fit p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">New Stock Transfer</h3>
            <form method="POST" action="{{ route('transfers.store') }}" class="space-y-3">
                @csrf
                <div><label class="r365-label">From Branch</label><select name="from_branch_id" class="r365-input">@foreach($branches as $b)<option value="{{ $b->id }}" @selected($b->id === $branchId)>{{ $b->name }}</option>@endforeach</select></div>
                <div><label class="r365-label">To Branch</label><select name="to_branch_id" class="r365-input">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                <div><label class="r365-label">Ingredient</label><select name="ingredient_id" class="r365-input">@foreach($ingredients as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="r365-label">Qty</label><input type="number" step="0.01" name="quantity" required class="r365-input"></div>
                    <div><label class="r365-label">Unit</label><select name="unit_id" class="r365-input">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->symbol }}</option>@endforeach</select></div>
                </div>
                <input name="notes" placeholder="Notes" class="r365-input">
                <button type="submit" class="r365-btn-primary w-full">Dispatch Transfer</button>
            </form>
        </div>
    @endif
</div>
@endsection
