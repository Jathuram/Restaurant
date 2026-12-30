@extends('layouts.app')
@section('title', 'Suppliers')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="r365-card min-w-0 overflow-hidden lg:col-span-2">
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th class="r365-th">Supplier</th><th class="r365-th">Contact</th><th class="r365-th">Terms</th><th class="r365-th text-right">Balance Due</th><th class="r365-th text-right">Pay</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($suppliers as $s)
                        <tr>
                            <td class="r365-td"><div class="font-bold text-slate-900">{{ $s->name }}</div><div class="text-xs text-slate-500">{{ $s->address }}</div></td>
                            <td class="r365-td text-xs">{{ $s->contact_person }}<br>{{ $s->phone }}</td>
                            <td class="r365-td text-xs">{{ $s->payment_terms }}</td>
                            <td class="r365-td text-right font-bold tabular-nums {{ $s->outstanding_balance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ money($s->outstanding_balance) }}</td>
                            <td class="r365-td text-right">
                                @if($s->outstanding_balance > 0 && auth()->user()->hasPermission('purchasing.manage'))
                                    <form method="POST" action="{{ route('suppliers.payments', $s) }}" class="inline-flex gap-1">
                                        @csrf
                                        <input type="hidden" name="method" value="bank_transfer">
                                        <input type="hidden" name="paid_at" value="{{ today()->toDateString() }}">
                                        <input type="number" step="0.01" max="{{ $s->outstanding_balance }}" name="amount" value="{{ $s->outstanding_balance }}" class="r365-input !w-24 !py-1 !text-xs">
                                        <button type="submit" class="r365-btn-primary !py-1 !px-2 !text-xs">Pay</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Settled</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $suppliers->links() }}</div>
    </div>
    @if(auth()->user()->hasPermission('purchasing.manage'))
        <div class="r365-card h-fit p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Register Supplier</h3>
            <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-3">
                @csrf
                <div><label class="r365-label">Company Name</label><input name="name" required class="r365-input"></div>
                <div><label class="r365-label">Contact Person</label><input name="contact_person" class="r365-input"></div>
                <div><label class="r365-label">Phone</label><input name="phone" class="r365-input"></div>
                <div><label class="r365-label">Email</label><input type="email" name="email" class="r365-input"></div>
                <div><label class="r365-label">Address</label><input name="address" class="r365-input"></div>
                <div><label class="r365-label">Payment Terms</label><input name="payment_terms" value="Net 30" class="r365-input"></div>
                <button type="submit" class="r365-btn-primary w-full">Save Supplier</button>
            </form>
        </div>
    @endif
</div>
@endsection
