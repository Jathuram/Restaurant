@extends('layouts.app')
@section('title', 'Cash Drawers & Shifts')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-6 lg:col-span-2">
        @if($openShift)
            <div class="r365-card p-5 border-emerald-300">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Current Open Shift — {{ $openShift->register?->name }}</h2>
                        <p class="text-xs text-slate-500">Opened {{ $openShift->opened_at->format('Y-m-d H:i') }}</p>
                    </div>
                    <x-status-badge status="open" />
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 text-xs">
                    <div class="rounded-lg bg-slate-50 p-3"><div class="text-slate-500">Opening</div><div class="mt-1 text-sm font-bold tabular-nums">{{ money($openShift->opening_balance) }}</div></div>
                    <div class="rounded-lg bg-emerald-50 p-3"><div class="text-emerald-700">Cash Sales</div><div class="mt-1 text-sm font-bold tabular-nums">{{ money($openShift->total_cash_sales) }}</div></div>
                    <div class="rounded-lg bg-sky-50 p-3"><div class="text-sky-700">Card / Bank / QR</div><div class="mt-1 text-sm font-bold tabular-nums">{{ money($openShift->total_card_sales + $openShift->total_bank_sales + $openShift->total_qr_sales) }}</div></div>
                    <div class="rounded-lg bg-orange-50 p-3"><div class="text-orange-700">Expected Drawer Cash</div><div class="mt-1 text-sm font-bold tabular-nums">{{ money($openShift->expected_cash) }}</div></div>
                </div>

                <div class="mt-5 grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                    <form method="POST" action="{{ route('shifts.movements', $openShift) }}" class="space-y-2.5">
                        @csrf
                        <h3 class="text-xs font-bold uppercase text-slate-600">Cash In / Out</h3>
                        <select name="type" class="r365-input !text-xs"><option value="cash_in">Cash In (+)</option><option value="cash_out">Cash Out (-)</option></select>
                        <input type="number" step="0.01" name="amount" placeholder="Amount" required class="r365-input !text-xs">
                        <input type="text" name="reason" placeholder="Reason" required class="r365-input !text-xs">
                        <button type="submit" class="r365-btn-secondary w-full !text-xs">Record Movement</button>
                    </form>
                    <form method="POST" action="{{ route('shifts.close', $openShift) }}" class="space-y-2.5">
                        @csrf
                        <h3 class="text-xs font-bold uppercase text-slate-600">Close Shift &amp; Reconcile</h3>
                        <input type="number" step="0.01" name="actual_cash" placeholder="Counted Cash in Drawer" required class="r365-input !text-xs">
                        <input type="text" name="closing_notes" placeholder="Closing notes" class="r365-input !text-xs">
                        <button type="submit" class="r365-btn-primary w-full !text-xs">Close Shift &amp; Print Report</button>
                    </form>
                </div>
            </div>
        @else
            <div class="r365-card p-5">
                <h2 class="text-base font-bold text-slate-900">Open Cashier Shift</h2>
                <form method="POST" action="{{ route('shifts.open') }}" class="mt-4 grid gap-3 sm:grid-cols-3">
                    @csrf
                    <select name="cash_register_id" required class="r365-input">
                        @foreach($registers as $reg)<option value="{{ $reg->id }}">{{ $reg->name }}</option>@endforeach
                    </select>
                    <input type="number" step="0.01" name="opening_balance" value="15000" required placeholder="Opening Balance" class="r365-input">
                    <button type="submit" class="r365-btn-primary">Open Shift</button>
                </form>
            </div>
        @endif

        <div class="r365-card overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Shift History</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50"><tr><th class="r365-th">Cashier</th><th class="r365-th">Opened</th><th class="r365-th">Status</th><th class="r365-th text-right">Expected</th><th class="r365-th text-right">Actual</th><th class="r365-th text-right">Report</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($shifts as $s)
                            <tr>
                                <td class="r365-td font-semibold">{{ $s->user?->name }}</td>
                                <td class="r365-td text-xs text-slate-500">{{ $s->opened_at->format('Y-m-d H:i') }}</td>
                                <td class="r365-td"><x-status-badge :status="$s->status" /></td>
                                <td class="r365-td text-right tabular-nums">{{ money($s->expected_cash) }}</td>
                                <td class="r365-td text-right tabular-nums">{{ $s->actual_cash !== null ? money($s->actual_cash) : '—' }}</td>
                                <td class="r365-td text-right"><a href="{{ route('print.closing', $s) }}" target="_blank" class="text-xs font-semibold text-orange-600 hover:underline">Closing Sheet</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="r365-card h-fit p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">Recent Drawer Movements</h3>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($openShift?->movements?->take(12) ?? [] as $m)
                <div class="flex justify-between py-2">
                    <div><div class="font-semibold capitalize">{{ str_replace('_', ' ', $m->type) }}</div><div class="text-slate-500">{{ $m->reason }}</div></div>
                    <span class="font-bold tabular-nums {{ in_array($m->type, ['cash_out','refund']) ? 'text-rose-600' : 'text-emerald-700' }}">{{ money($m->amount) }}</span>
                </div>
            @empty
                <div class="py-6 text-center text-slate-400">No movements yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
