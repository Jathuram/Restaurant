@extends('layouts.app')
@section('title', 'Invoices & Payments')
@section('content')
<div class="space-y-6">
    <div class="r365-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-900">Invoices</h2>
            <form method="GET" class="flex gap-2">
                <input name="search" value="{{ request('search') }}" placeholder="INV-..." class="r365-input !w-44 !py-1.5 !text-xs">
                <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Search</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr><th class="r365-th">Invoice #</th><th class="r365-th">Order #</th><th class="r365-th">Date</th><th class="r365-th">Status</th><th class="r365-th text-right">Total</th><th class="r365-th text-right">Paid</th><th class="r365-th text-right">Print</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($invoices as $inv)
                        <tr>
                            <td class="r365-td font-bold text-slate-900">{{ $inv->invoice_number }}</td>
                            <td class="r365-td text-orange-600"><a href="{{ route('orders.show', $inv->order_id) }}">{{ $inv->order?->order_number }}</a></td>
                            <td class="r365-td text-xs text-slate-500">{{ $inv->invoice_date->format('Y-m-d') }}</td>
                            <td class="r365-td"><x-status-badge :status="$inv->status" /></td>
                            <td class="r365-td text-right font-semibold tabular-nums">{{ money($inv->grand_total) }}</td>
                            <td class="r365-td text-right tabular-nums text-emerald-700">{{ money($inv->paid_amount) }}</td>
                            <td class="r365-td text-right whitespace-nowrap text-xs">
                                <a href="{{ route('print.receipt', $inv->order_id) }}" target="_blank" class="text-orange-600 hover:underline">80mm</a> •
                                <a href="{{ route('print.invoice', $inv->order_id) }}" target="_blank" class="text-slate-700 hover:underline">A4</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $invoices->links() }}</div>
    </div>

    <div class="r365-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Recent Payment Ledger</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th class="r365-th">Payment #</th><th class="r365-th">Order #</th><th class="r365-th">Method</th><th class="r365-th">Received By</th><th class="r365-th text-right">Amount</th><th class="r365-th">Time</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($payments as $p)
                        <tr>
                            <td class="r365-td font-mono text-xs">{{ $p->payment_number }}</td>
                            <td class="r365-td text-orange-600"><a href="{{ route('orders.show', $p->order_id) }}">{{ $p->order?->order_number }}</a></td>
                            <td class="r365-td uppercase text-xs font-semibold">{{ str_replace('_', ' ', $p->method) }}</td>
                            <td class="r365-td text-xs">{{ $p->receiver?->name }}</td>
                            <td class="r365-td text-right font-bold text-emerald-700 tabular-nums">{{ money($p->amount) }}</td>
                            <td class="r365-td text-xs text-slate-500">{{ $p->paid_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
