@extends('layouts.app')
@section('title', 'Reservations')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="r365-card min-w-0 overflow-hidden lg:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-900">Table Reservations</h2>
            <form method="GET" class="flex gap-2">
                <input type="date" name="date" value="{{ request('date') }}" class="r365-input !w-auto !py-1.5 !text-xs">
                <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th class="r365-th">Code / Guest</th><th class="r365-th">Date &amp; Time</th><th class="r365-th">Table</th><th class="r365-th">Guests</th><th class="r365-th">Status</th><th class="r365-th text-right">Update</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reservations as $res)
                        <tr>
                            <td class="r365-td"><div class="font-bold text-slate-900">{{ $res->customer_name }}</div><div class="text-xs text-slate-500">{{ $res->reservation_code }} • {{ $res->customer_phone }}</div></td>
                            <td class="r365-td text-xs font-medium">{{ $res->reservation_date->format('Y-m-d') }}<br>{{ substr($res->start_time,0,5) }}–{{ substr($res->end_time,0,5) }}</td>
                            <td class="r365-td font-bold">{{ $res->table?->table_number ?? 'TBA' }}</td>
                            <td class="r365-td">{{ $res->guest_count }}</td>
                            <td class="r365-td"><x-status-badge :status="$res->status" /></td>
                            <td class="r365-td text-right">
                                <form method="POST" action="{{ route('reservations.status', $res) }}" class="inline-flex gap-1">
                                    @csrf
                                    <select name="status" class="r365-input !w-auto !py-1 !text-[11px]" onchange="this.form.submit()">
                                        @foreach(['confirmed','seated','completed','cancelled','no_show'] as $st)
                                            <option value="{{ $st }}" @selected($res->status === $st)>{{ ucfirst(str_replace('_',' ',$st)) }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">No reservations found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $reservations->links() }}</div>
    </div>

    <div class="r365-card h-fit p-5">
        <h3 class="mb-3 text-sm font-bold text-slate-900">New Reservation (Conflict Checked)</h3>
        <form method="POST" action="{{ route('reservations.store') }}" class="space-y-3">
            @csrf
            <div><label class="r365-label">Guest Name</label><input name="customer_name" required class="r365-input"></div>
            <div><label class="r365-label">Phone</label><input name="customer_phone" required class="r365-input"></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="r365-label">Guests</label><input type="number" name="guest_count" value="4" min="1" required class="r365-input"></div>
                <div><label class="r365-label">Table</label><select name="restaurant_table_id" required class="r365-input">@foreach($tables as $t)<option value="{{ $t->id }}">{{ $t->table_number }} ({{ $t->capacity }}p)</option>@endforeach</select></div>
            </div>
            <div><label class="r365-label">Date</label><input type="date" name="reservation_date" value="{{ today()->toDateString() }}" required class="r365-input"></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="r365-label">Start Time</label><input type="time" name="start_time" value="19:00" required class="r365-input"></div>
                <div><label class="r365-label">End Time</label><input type="time" name="end_time" value="21:00" required class="r365-input"></div>
            </div>
            <div><label class="r365-label">Deposit (LKR)</label><input type="number" step="0.01" name="deposit_amount" value="0" class="r365-input"></div>
            <div><label class="r365-label">Notes</label><textarea name="notes" rows="2" class="r365-input"></textarea></div>
            <button type="submit" class="r365-btn-primary w-full">Confirm Reservation</button>
        </form>
    </div>
</div>
@endsection
