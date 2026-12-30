@extends('layouts.app')
@section('title', 'Customers & Loyalty')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-6 lg:col-span-2">
        <div class="r365-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
                <form method="GET" class="flex gap-2">
                    <input name="search" value="{{ request('search') }}" placeholder="Search name, phone, email..." class="r365-input !w-56 !py-1.5 !text-xs">
                    <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Search</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50"><tr><th class="r365-th">Customer</th><th class="r365-th">Tier</th><th class="r365-th text-right">Points</th><th class="r365-th text-right">Orders</th><th class="r365-th text-right">Total Spent</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($customers as $c)
                            <tr class="hover:bg-slate-50">
                                <td class="r365-td"><a href="{{ route('customers.show', $c) }}" class="font-bold text-orange-600 hover:underline">{{ $c->name }}</a><div class="text-xs text-slate-500">{{ $c->phone }}</div></td>
                                <td class="r365-td"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold uppercase text-slate-700">{{ $c->membership_level }}</span></td>
                                <td class="r365-td text-right font-bold tabular-nums">{{ number_format($c->loyalty_points) }}</td>
                                <td class="r365-td text-right tabular-nums">{{ $c->orders_count }}</td>
                                <td class="r365-td text-right font-semibold tabular-nums">{{ money($c->total_spent ?? 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $customers->links() }}</div>
        </div>
    </div>
    <div class="space-y-6">
        @if(auth()->user()->hasPermission('customers.manage'))
            <div class="r365-card p-5">
                <h3 class="mb-3 text-sm font-bold text-slate-900">Register Customer</h3>
                <form method="POST" action="{{ route('customers.store') }}" class="space-y-3">
                    @csrf
                    <div><label class="r365-label">Name</label><input name="name" required class="r365-input"></div>
                    <div><label class="r365-label">Phone</label><input name="phone" required class="r365-input"></div>
                    <div><label class="r365-label">Email</label><input type="email" name="email" class="r365-input"></div>
                    <div><label class="r365-label">City</label><input name="city" class="r365-input"></div>
                    <button type="submit" class="r365-btn-primary w-full">Add Customer</button>
                </form>
            </div>
        @endif
        <div class="r365-card p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Recent Customer Feedback</h3>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($feedbacks as $f)
                    <div class="py-2.5">
                        <div class="flex justify-between font-bold"><span>{{ $f->customer_name }}</span><span class="text-amber-500">{{ str_repeat('★', $f->rating) }}</span></div>
                        <p class="mt-1 text-slate-600">{{ $f->comment }}</p>
                    </div>
                @empty
                    <div class="py-4 text-slate-400">No feedback yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
