@extends('layouts.app')
@section('title', 'Expense Management')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-4 lg:col-span-2">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-stat-card label="Approved Expenses" :value="money($totalApproved)" icon="wallet" color="rose" />
            <x-stat-card label="Pending Approval" :value="money($totalPending)" icon="clock" color="amber" />
        </div>
        <div class="r365-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50"><tr><th class="r365-th">Ref / Title</th><th class="r365-th">Category</th><th class="r365-th">Date</th><th class="r365-th">Status</th><th class="r365-th text-right">Amount</th><th class="r365-th text-right">Action</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($expenses as $e)
                            <tr>
                                <td class="r365-td">
                                    <div class="font-bold text-slate-900">{{ $e->title }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $e->expense_number }} • {{ $e->vendor_name }} @if($e->attachment_path) • <a href="{{ asset('storage/' . $e->attachment_path) }}" target="_blank" class="font-semibold text-orange-600 hover:underline">Attachment</a>@endif</div>
                                </td>
                                <td class="r365-td text-xs">{{ $e->category?->name }}</td>
                                <td class="r365-td text-xs text-slate-500">{{ $e->expense_date->format('Y-m-d') }}</td>
                                <td class="r365-td"><x-status-badge :status="$e->status" /></td>
                                <td class="r365-td text-right font-bold tabular-nums">{{ money($e->amount) }}</td>
                                <td class="r365-td text-right whitespace-nowrap">
                                    @if($e->status === 'pending' && auth()->user()->hasPermission('expenses.approve'))
                                        <form method="POST" action="{{ route('expenses.approve', $e) }}" class="inline">@csrf<input type="hidden" name="status" value="approved"><button class="text-xs font-bold text-emerald-600 hover:underline">Approve</button></form>
                                        <form method="POST" action="{{ route('expenses.approve', $e) }}" class="ml-2 inline">@csrf<input type="hidden" name="status" value="rejected"><button class="text-xs font-bold text-rose-600 hover:underline">Reject</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $expenses->links() }}</div>
        </div>
    </div>
    @if(auth()->user()->hasPermission('expenses.manage'))
        <div class="r365-card h-fit p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Record Expense</h3>
            <form method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div><label class="r365-label">Category</label><select name="category_id" class="r365-input">@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                <div><label class="r365-label">Title</label><input name="title" required class="r365-input"></div>
                <div><label class="r365-label">Amount (LKR)</label><input type="number" step="0.01" name="amount" required class="r365-input"></div>
                <div><label class="r365-label">Date</label><input type="date" name="expense_date" value="{{ today()->toDateString() }}" required class="r365-input"></div>
                <div><label class="r365-label">Payment Method</label><select name="payment_method" class="r365-input"><option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option><option value="card">Card</option><option value="cheque">Cheque</option></select></div>
                <div><label class="r365-label">Vendor</label><input name="vendor_name" class="r365-input"></div>
                <div><label class="r365-label">Receipt / Attachment</label><input type="file" name="attachment" class="r365-input !py-1.5 !text-xs"></div>
                <button type="submit" class="r365-btn-primary w-full">Save Expense</button>
            </form>
            <form method="POST" action="{{ route('expenses.categories.store') }}" class="mt-5 space-y-2 border-t border-slate-100 pt-4">
                @csrf
                <div class="r365-label">Add Expense Category</div>
                <div class="grid grid-cols-3 gap-2">
                    <input name="name" required placeholder="Name" class="r365-input !py-1.5 !text-xs col-span-2">
                    <input name="code" required placeholder="CODE" class="r365-input !py-1.5 !text-xs">
                </div>
                <button type="submit" class="r365-btn-secondary w-full !py-1.5 !text-xs">+ Add Category</button>
            </form>
        </div>
    @endif
</div>
@endsection
