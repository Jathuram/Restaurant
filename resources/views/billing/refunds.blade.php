@extends('layouts.app')
@section('title', 'Refunds & Credit Notes')
@section('content')
<div class="r365-card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="r365-th">Credit Note #</th><th class="r365-th">Order #</th><th class="r365-th">Method</th><th class="r365-th">Reason</th><th class="r365-th text-right">Amount</th><th class="r365-th">Date</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($refunds as $r)
                    <tr>
                        <td class="r365-td font-bold text-rose-700">{{ $r->credit_note_number }}</td>
                        <td class="r365-td"><a href="{{ route('orders.show', $r->order_id) }}" class="text-orange-600 hover:underline">{{ $r->order?->order_number }}</a></td>
                        <td class="r365-td uppercase text-xs">{{ $r->method }}</td>
                        <td class="r365-td text-xs">{{ $r->reason }}</td>
                        <td class="r365-td text-right font-bold text-rose-700 tabular-nums">{{ money($r->amount) }}</td>
                        <td class="r365-td text-xs text-slate-500">{{ $r->refunded_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">No refunds recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 px-4 py-3">{{ $refunds->links() }}</div>
</div>
@endsection
