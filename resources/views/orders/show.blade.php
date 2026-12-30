@extends('layouts.app')
@section('title', 'Order ' . $order->order_number)
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    {{-- Main Left --}}
    <div class="min-w-0 space-y-6 lg:col-span-2">
        <div class="r365-card p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold text-slate-900">{{ $order->order_number }}</h2>
                        <x-status-badge :status="$order->status" />
                        <x-status-badge :status="$order->payment_status" />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ ucfirst(str_replace('_', ' ', $order->order_type)) }} • Source: {{ strtoupper($order->order_source) }} •
                        {{ $order->table?->table_number ? 'Table ' . $order->table->table_number : 'No table' }} •
                        {{ $order->created_at->format('Y-m-d H:i') }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('print.receipt', ['order' => $order->id, 'width' => '80']) }}" target="_blank" class="r365-btn-secondary !py-1.5 !text-xs">80mm Receipt</a>
                    <a href="{{ route('print.receipt', ['order' => $order->id, 'width' => '58']) }}" target="_blank" class="r365-btn-secondary !py-1.5 !text-xs">58mm</a>
                    <a href="{{ route('print.kot', $order) }}" target="_blank" class="r365-btn-secondary !py-1.5 !text-xs">KOT</a>
                    <a href="{{ route('print.invoice', $order) }}" target="_blank" class="r365-btn-secondary !py-1.5 !text-xs">A4 Invoice</a>
                    <a href="{{ route('print.invoice', ['order' => $order->id, 'format' => 'pdf']) }}" class="r365-btn-secondary !py-1.5 !text-xs">PDF</a>
                </div>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="r365-th">Item</th>
                            <th class="r365-th text-right">Qty</th>
                            <th class="r365-th text-right">Unit Price</th>
                            <th class="r365-th text-right">Total</th>
                            <th class="r365-th">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($order->items as $it)
                            <tr>
                                <td class="r365-td">
                                    <div class="font-semibold text-slate-900">{{ $it->item_name }} @if($it->variation_name)<span class="text-xs text-orange-600">({{ $it->variation_name }})</span>@endif</div>
                                    @if($it->modifiers->count())<div class="text-[11px] text-slate-500">+ {{ $it->modifiers->pluck('modifier_name')->implode(', ') }}</div>@endif
                                    @if($it->special_instructions)<div class="text-[11px] italic text-amber-700">{{ $it->special_instructions }}</div>@endif
                                </td>
                                <td class="r365-td text-right tabular-nums">{{ (float)$it->quantity }}</td>
                                <td class="r365-td text-right tabular-nums">{{ money($it->unit_price + $it->modifier_total) }}</td>
                                <td class="r365-td text-right font-semibold tabular-nums">{{ money($it->line_total) }}</td>
                                <td class="r365-td"><x-status-badge :status="$it->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 ml-auto max-w-xs space-y-1.5 text-sm">
                <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="tabular-nums">{{ money($order->subtotal) }}</span></div>
                @if($order->item_discount_total + $order->order_discount_amount > 0)
                    <div class="flex justify-between text-emerald-600"><span>Discounts</span><span class="tabular-nums">-{{ money($order->item_discount_total + $order->order_discount_amount) }}</span></div>
                @endif
                <div class="flex justify-between text-slate-600"><span>Service Charge ({{ $order->service_charge_rate }}%)</span><span class="tabular-nums">{{ money($order->service_charge_amount) }}</span></div>
                <div class="flex justify-between text-slate-600"><span>Tax ({{ $order->tax_rate }}%)</span><span class="tabular-nums">{{ money($order->tax_amount) }}</span></div>
                @if($order->delivery_charge > 0)
                    <div class="flex justify-between text-slate-600"><span>Delivery</span><span class="tabular-nums">{{ money($order->delivery_charge) }}</span></div>
                @endif
                <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900"><span>Grand Total</span><span class="tabular-nums">{{ money($order->grand_total) }}</span></div>
                <div class="flex justify-between text-emerald-700"><span>Paid</span><span class="tabular-nums">{{ money($order->paid_amount) }}</span></div>
                <div class="flex justify-between font-bold text-rose-600"><span>Balance Due</span><span class="tabular-nums">{{ money($order->balance_due) }}</span></div>
            </div>
        </div>

        {{-- Add Item to Active Order --}}
        @if(!$order->isFinalized() && auth()->user()->hasPermission('orders.update'))
            <div class="r365-card p-5">
                <h3 class="mb-3 text-sm font-bold text-slate-900">Add Item to Order (Auto-sends to Kitchen)</h3>
                <form method="POST" action="{{ route('orders.items.add', $order) }}" class="grid gap-3 sm:grid-cols-4">
                    @csrf
                    <select name="menu_item_id" required class="r365-input sm:col-span-2">
                        @foreach($menuItems as $mi)
                            <option value="{{ $mi->id }}">{{ $mi->name }} — {{ money($mi->base_price) }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="quantity" value="1" min="1" class="r365-input">
                    <button type="submit" class="r365-btn-primary">Add Item</button>
                </form>
            </div>
        @endif

        {{-- Payments & Refunds History --}}
        <div class="r365-card p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Payments &amp; Refunds</h3>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($order->payments as $p)
                    <div class="flex items-center justify-between py-2.5">
                        <div>
                            <div class="font-bold text-slate-900">{{ $p->payment_number }} • {{ strtoupper(str_replace('_', ' ', $p->method)) }}</div>
                            <div class="text-slate-500">{{ $p->paid_at?->format('Y-m-d H:i') }} • By {{ $p->receiver?->name ?? 'System' }}</div>
                        </div>
                        <div class="font-bold text-emerald-700 tabular-nums">{{ money($p->amount) }}</div>
                    </div>
                @empty
                    <div class="py-4 text-slate-400">No payments recorded yet.</div>
                @endforelse
                @foreach($order->refunds as $r)
                    <div class="flex items-center justify-between bg-rose-50/50 px-2 py-2.5">
                        <div>
                            <div class="font-bold text-rose-700">REFUND {{ $r->credit_note_number }} ({{ strtoupper($r->method) }})</div>
                            <div class="text-rose-600">{{ $r->reason }}</div>
                        </div>
                        <div class="font-bold text-rose-700 tabular-nums">-{{ money($r->amount) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Right Column Controls --}}
    <div class="space-y-5">
        {{-- Record Payment --}}
        @if($order->balance_due > 0 && $order->status !== 'cancelled' && auth()->user()->hasPermission('payments.record'))
            <div class="r365-card p-5">
                <h3 class="mb-3 text-sm font-bold text-slate-900">Record Payment</h3>
                <form method="POST" action="{{ route('orders.payments.store', $order) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="ord-{{ $order->id }}-{{ Str::random(10) }}">
                    <div>
                        <label class="r365-label">Payment Method</label>
                        <select name="payments[0][method]" class="r365-input">
                            <option value="cash">Cash</option>
                            <option value="card">Card</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="qr">QR Payment</option>
                        </select>
                    </div>
                    <div>
                        <label class="r365-label">Amount (Max {{ money($order->balance_due) }})</label>
                        <input type="number" step="0.01" min="0.01" name="payments[0][amount]" value="{{ $order->balance_due }}" required class="r365-input tabular-nums">
                    </div>
                    <div>
                        <label class="r365-label">Tendered (for Cash change)</label>
                        <input type="number" step="0.01" name="payments[0][tendered_amount]" value="{{ $order->balance_due }}" class="r365-input tabular-nums">
                    </div>
                    <div>
                        <label class="r365-label">Reference # (Optional)</label>
                        <input type="text" name="payments[0][reference_number]" class="r365-input">
                    </div>
                    <button type="submit" class="r365-btn-primary w-full">Record Payment</button>
                </form>
            </div>
        @endif

        {{-- Status Workflow --}}
        <div class="r365-card p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Order Status Workflow</h3>
            <form method="POST" action="{{ route('orders.status', $order) }}" class="space-y-3">
                @csrf
                <select name="status" class="r365-input">
                    @foreach(['pending','accepted','preparing','ready','served','completed','cancelled'] as $st)
                        <option value="{{ $st }}" @selected($order->status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
                <input type="text" name="reason" placeholder="Reason (required if cancelling)" class="r365-input">
                <button type="submit" class="r365-btn-secondary w-full">Update Status</button>
            </form>
        </div>

        {{-- Transfer / Merge / Split --}}
        @if(!$order->isFinalized() && (auth()->user()->hasPermission('orders.update') || auth()->user()->hasPermission('orders.split_merge')))
            <div class="r365-card space-y-4 p-5">
                @if(auth()->user()->hasPermission('orders.update'))
                    <div>
                        <h3 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-600">Transfer Table</h3>
                        <form method="POST" action="{{ route('orders.transfer', $order) }}" class="flex gap-2">
                            @csrf
                            <select name="table_id" class="r365-input !py-1.5 !text-xs">
                                @foreach($tables as $t)
                                    <option value="{{ $t->id }}" @selected($t->id === $order->table_id)>{{ $t->table_number }} ({{ $t->status }})</option>
                                @endforeach
                            </select>
                            <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Move</button>
                        </form>
                    </div>
                @endif

                @if($mergeCandidates->count() && auth()->user()->hasPermission('orders.split_merge'))
                    <div class="border-t border-slate-100 pt-3">
                        <h3 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-600">Merge Another Order Here</h3>
                        <form method="POST" action="{{ route('orders.merge', $order) }}" class="flex gap-2">
                            @csrf
                            <select name="secondary_order_id" class="r365-input !py-1.5 !text-xs">
                                @foreach($mergeCandidates as $mc)
                                    <option value="{{ $mc->id }}">{{ $mc->order_number }} ({{ money($mc->grand_total) }})</option>
                                @endforeach
                            </select>
                            <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Merge</button>
                        </form>
                    </div>
                @endif

                @if($order->items->where('status', '!=', 'cancelled')->count() && auth()->user()->hasPermission('orders.split_merge'))
                    @php
                        $splitRows = $order->items->where('status', '!=', 'cancelled')->map(fn($it) => [
                            'id' => $it->id,
                            'name' => $it->item_name,
                            'qty' => (float) $it->quantity,
                            'unit_price' => (float) $it->unit_price + (float) $it->modifier_total,
                            'line_total' => (float) $it->line_total,
                        ])->values();
                    @endphp
                    <div class="border-t border-slate-100 pt-3" x-data="splitBill(@js($splitRows), {{ (float)$order->tax_rate }}, {{ (float)$order->service_charge_rate }}, {{ (float)$order->grand_total }})">
                        <h3 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-600">Split Bill to New Order</h3>
                        <form method="POST" action="{{ route('orders.split', $order) }}" @submit="validateSplit($event)" class="space-y-2.5">
                            @csrf
                            <div class="space-y-2">
                                <template x-for="row in rows" :key="row.id">
                                    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-xs">
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate font-semibold text-slate-800" x-text="row.name"></div>
                                            <div class="text-[10px] text-slate-500">Max: <span x-text="row.qty"></span> • <span x-text="window.formatLkr(row.unit_price)"></span></div>
                                        </div>
                                        <input type="number" step="1" min="0" :max="row.qty"
                                               :name="`quantities[${row.id}]`"
                                               x-model.number="moveQty[row.id]"
                                               class="r365-input !w-16 !py-1 !text-xs text-center tabular-nums">
                                    </div>
                                </template>
                            </div>
                            <div class="rounded-lg bg-slate-100 p-2.5 text-[11px] space-y-1">
                                <div class="flex justify-between"><span>Split Bill Est. (incl. tax/SC):</span><strong class="text-orange-600 tabular-nums" x-text="window.formatLkr(splitTotal)"></strong></div>
                                <div class="flex justify-between"><span>Remaining Order Est.:</span><strong class="text-slate-900 tabular-nums" x-text="window.formatLkr(remainingTotal)"></strong></div>
                            </div>
                            <p x-show="error" class="text-[11px] font-semibold text-rose-600" x-text="error"></p>
                            <button type="submit" class="r365-btn-secondary !border-orange-300 !bg-orange-50 w-full !py-1.5 !text-xs !font-bold !text-orange-700 hover:!bg-orange-100">
                                Split Selected Items
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        {{-- Refund Form --}}
        @if($order->paid_amount > 0 && auth()->user()->hasPermission('refunds.process'))
            <div class="r365-card p-5">
                <h3 class="mb-3 text-sm font-bold text-rose-700">Issue Refund / Credit Note</h3>
                <form method="POST" action="{{ route('orders.refunds.store', $order) }}" class="space-y-2.5">
                    @csrf
                    <input type="number" step="0.01" min="0.01" max="{{ $order->paid_amount }}" name="amount" placeholder="Refund amount" required class="r365-input !text-xs">
                    <select name="method" class="r365-input !text-xs">
                        <option value="cash">Cash</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option><option value="qr">QR</option>
                    </select>
                    <input type="text" name="reason" placeholder="Reason for refund" required class="r365-input !text-xs">
                    <label class="flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="restock_items" value="1" class="rounded"> Reverse deducted stock</label>
                    <button type="submit" class="r365-btn-danger w-full !py-1.5 !text-xs">Process Refund</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
function splitBill(rows, taxRate, scRate, originalGrand) {
    const moveQty = {};
    rows.forEach(r => moveQty[r.id] = 0);
    return {
        rows,
        moveQty,
        error: '',
        get splitSub() {
            return this.rows.reduce((s, r) => {
                const q = Math.max(0, Math.min(r.qty, Number(this.moveQty[r.id] || 0)));
                return s + ((r.line_total / r.qty) * q);
            }, 0);
        },
        get splitTotal() {
            const sub = this.splitSub;
            return Math.round((sub + sub * (taxRate / 100) + sub * (scRate / 100)) * 100) / 100;
        },
        get remainingTotal() {
            return Math.max(0, Math.round((originalGrand - this.splitTotal) * 100) / 100);
        },
        validateSplit(e) {
            this.error = '';
            const totalMoved = this.rows.reduce((s, r) => s + Number(this.moveQty[r.id] || 0), 0);
            const totalAvailable = this.rows.reduce((s, r) => s + r.qty, 0);
            if (totalMoved <= 0) {
                e.preventDefault();
                this.error = 'Select at least 1 item quantity to split.';
                return;
            }
            if (totalMoved >= totalAvailable) {
                e.preventDefault();
                this.error = 'Leave at least 1 item on the original order.';
                return;
            }
        }
    };
}
</script>
@endpush
