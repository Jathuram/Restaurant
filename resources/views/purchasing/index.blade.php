@extends('layouts.app')
@section('title', 'Purchase Orders & GRN')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-6 lg:col-span-2">
        <div class="r365-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Purchase Orders</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50"><tr><th class="r365-th">PO #</th><th class="r365-th">Supplier</th><th class="r365-th">Status</th><th class="r365-th text-right">Total</th><th class="r365-th text-right">Action</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($purchaseOrders as $po)
                            <tr>
                                <td class="r365-td font-bold">{{ $po->po_number }}<div class="text-[11px] font-normal text-slate-400">{{ $po->order_date->format('Y-m-d') }}</div></td>
                                <td class="r365-td text-xs">{{ $po->supplier?->name }}</td>
                                <td class="r365-td"><x-status-badge :status="$po->status" /></td>
                                <td class="r365-td text-right font-semibold tabular-nums">{{ money($po->total_amount) }}</td>
                                <td class="r365-td text-right whitespace-nowrap">
                                    @if($po->status === 'pending_approval' && auth()->user()->hasPermission('purchasing.approve'))
                                        <form method="POST" action="{{ route('purchases.approve', $po) }}" class="inline">@csrf
                                            <button class="r365-btn-secondary !py-1 !px-2 !text-xs">Approve</button>
                                        </form>
                                    @endif
                                    @if(in_array($po->status, ['approved', 'pending_approval']) && auth()->user()->hasPermission('purchasing.manage'))
                                        <form method="POST" action="{{ route('purchases.receive', $po) }}" class="inline">@csrf
                                            <button class="r365-btn-primary !py-1 !px-2 !text-xs">Receive GRN</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="r365-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Recent Goods Received Notes (GRN)</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50"><tr><th class="r365-th">GRN #</th><th class="r365-th">PO #</th><th class="r365-th">Supplier</th><th class="r365-th text-right">Amount</th><th class="r365-th">Date</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($grns as $g)
                            <tr><td class="r365-td font-bold">{{ $g->grn_number }}</td><td class="r365-td">{{ $g->purchaseOrder?->po_number ?? 'Direct' }}</td><td class="r365-td">{{ $g->supplier?->name }}</td><td class="r365-td text-right font-semibold tabular-nums">{{ money($g->total_amount) }}</td><td class="r365-td">{{ $g->received_date->format('Y-m-d') }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="r365-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Purchase Returns Ledger</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50"><tr><th class="r365-th">Return #</th><th class="r365-th">Supplier</th><th class="r365-th">Items</th><th class="r365-th">Reason</th><th class="r365-th text-right">Credit Total</th><th class="r365-th">Date</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($returns as $ret)
                            <tr>
                                <td class="r365-td font-bold text-rose-700">{{ $ret->return_number }}</td>
                                <td class="r365-td">{{ $ret->supplier?->name }}</td>
                                <td class="r365-td">@foreach($ret->items as $ri){{ $ri->ingredient?->name }} ({{ (float)$ri->quantity }} {{ $ri->unit?->symbol }})<br>@endforeach</td>
                                <td class="r365-td text-slate-600">{{ $ret->reason }}</td>
                                <td class="r365-td text-right font-bold text-rose-700 tabular-nums">-{{ money($ret->total_amount) }}</td>
                                <td class="r365-td whitespace-nowrap text-slate-500">{{ $ret->return_date?->format('Y-m-d') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-8 text-center text-slate-400">No purchase returns recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(auth()->user()->hasPermission('purchasing.manage'))
        <div class="min-w-0 space-y-6">
            <div class="r365-card p-5">
                <h3 class="mb-3 text-sm font-bold text-slate-900">Create Purchase Order</h3>
                <form method="POST" action="{{ route('purchases.store') }}" class="space-y-3">
                    @csrf
                    <div><label class="r365-label">Supplier</label><select name="supplier_id" class="r365-input">@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
                    <div><label class="r365-label">Order Date</label><input type="date" name="order_date" value="{{ today()->toDateString() }}" required class="r365-input"></div>
                    <div><label class="r365-label">Ingredient</label><select name="items[0][ingredient_id]" class="r365-input">@foreach($ingredients as $i)<option value="{{ $i->id }}">{{ $i->name }}</option>@endforeach</select></div>
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="r365-label">Qty</label><input type="number" step="0.01" min="0.01" name="items[0][quantity_ordered]" value="10" required class="r365-input"></div>
                        <div><label class="r365-label">Unit</label><select name="items[0][unit_id]" class="r365-input">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->symbol }}</option>@endforeach</select></div>
                    </div>
                    <div><label class="r365-label">Unit Cost (LKR per unit)</label><input type="number" step="0.01" min="0" name="items[0][unit_cost]" required class="r365-input"></div>
                    <button type="submit" class="r365-btn-primary w-full">Create PO</button>
                </form>
            </div>

            <div class="r365-card p-5" x-data="{ rQty: 1, rCost: 0 }">
                <h3 class="mb-1 text-sm font-bold text-rose-700">Record Purchase Return</h3>
                <p class="mb-3 text-[11px] text-slate-500">Deducts branch inventory and reduces supplier balance due.</p>
                <form method="POST" action="{{ route('purchases.returns') }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="r365-label">Supplier</label>
                        <select name="supplier_id" required class="r365-input">
                            @foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }} (Bal: {{ money($s->outstanding_balance) }})</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="r365-label">Reference GRN (optional)</label>
                        <select name="goods_received_note_id" class="r365-input">
                            <option value="">None / Direct Return</option>
                            @foreach($grns as $g)<option value="{{ $g->id }}">{{ $g->grn_number }} ({{ $g->supplier?->name }})</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="r365-label">Ingredient</label>
                        <select name="ingredient_id" required class="r365-input">
                            @foreach($ingredients as $i)<option value="{{ $i->id }}">{{ $i->name }} ({{ $i->baseUnit?->symbol }})</option>@endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div><label class="r365-label">Return Qty</label><input type="number" step="0.01" min="0.01" name="quantity" x-model.number="rQty" required class="r365-input tabular-nums"></div>
                        <div><label class="r365-label">Unit</label><select name="unit_id" class="r365-input">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->symbol }}</option>@endforeach</select></div>
                    </div>
                    <div><label class="r365-label">Unit Cost (LKR per unit)</label><input type="number" step="0.01" min="0" name="unit_cost" x-model.number="rCost" required class="r365-input tabular-nums"></div>
                    <div class="rounded-lg bg-rose-50 px-3 py-2 text-xs flex justify-between">
                        <span class="text-rose-700">Return Credit Total:</span>
                        <strong class="text-rose-800 tabular-nums" x-text="window.formatLkr((rQty || 0) * (rCost || 0))"></strong>
                    </div>
                    <div><label class="r365-label">Reason</label><input name="reason" required placeholder="e.g., Damaged delivery, expired batch" class="r365-input"></div>
                    <button type="submit" class="r365-btn-danger w-full">Submit Purchase Return</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
