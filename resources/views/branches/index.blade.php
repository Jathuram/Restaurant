@extends('layouts.app')
@section('title', 'Branches')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        @foreach($branches as $b)
            @php $stat = $salesByBranch[$b->id] ?? null; @endphp
            <div class="r365-card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-slate-900">{{ $b->name }}</h3>
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-mono text-slate-600">{{ $b->code }}</span>
                            <x-status-badge :status="$b->is_active ? 'active' : 'inactive'" />
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $b->address }} • {{ $b->city }} • {{ $b->phone }}</p>
                        <p class="mt-1 text-xs text-slate-500">Hours: {{ substr($b->opening_time, 0, 5) }} – {{ substr($b->closing_time, 0, 5) }} • VAT: {{ $b->tax_number ?: 'N/A' }}</p>
                    </div>
                    @if(auth()->user()->hasPermission('branches.manage'))
                        <form method="POST" action="{{ route('branches.toggle', $b) }}">@csrf
                            <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">{{ $b->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                    @endif
                </div>
                <div class="mt-4 grid grid-cols-3 gap-3 border-t border-slate-100 pt-3 text-center text-xs">
                    <div><div class="text-lg font-bold text-slate-900">{{ $b->tables_count }}</div><div class="text-slate-500">Tables</div></div>
                    <div><div class="text-lg font-bold text-slate-900">{{ $stat?->orders_count ?? 0 }}</div><div class="text-slate-500">Orders</div></div>
                    <div><div class="text-lg font-bold text-orange-600 tabular-nums">{{ money($stat?->total_sales ?? 0) }}</div><div class="text-slate-500">Sales</div></div>
                </div>
            </div>
        @endforeach
    </div>

    @if(auth()->user()->hasPermission('branches.manage'))
        <div class="r365-card h-fit p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Add New Branch</h3>
            <form method="POST" action="{{ route('branches.store') }}" class="space-y-3">
                @csrf
                <div><label class="r365-label">Branch Name</label><input name="name" required class="r365-input"></div>
                <div><label class="r365-label">Branch Code</label><input name="code" required placeholder="GAL-01" class="r365-input"></div>
                <div><label class="r365-label">City</label><input name="city" class="r365-input"></div>
                <div><label class="r365-label">Address</label><input name="address" class="r365-input"></div>
                <div><label class="r365-label">Phone</label><input name="phone" class="r365-input"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="r365-label">Opens</label><input type="time" name="opening_time" value="08:00" required class="r365-input"></div>
                    <div><label class="r365-label">Closes</label><input type="time" name="closing_time" value="23:00" required class="r365-input"></div>
                </div>
                <button type="submit" class="r365-btn-primary w-full">Create Branch</button>
            </form>
        </div>
    @endif
</div>
@endsection
