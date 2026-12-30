@extends('layouts.app')
@section('title', 'Staff & Attendance')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="r365-card min-w-0 overflow-hidden lg:col-span-2">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Employees &amp; Today's Attendance</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200">
                <thead class="bg-slate-50"><tr><th class="r365-th">Employee</th><th class="r365-th">Position</th><th class="r365-th">Today</th><th class="r365-th text-right">Sales Perf</th><th class="r365-th text-right">Clock</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($employees as $emp)
                        @php
                            $att = $emp->attendances->first();
                            $perf = $emp->user_id ? ($waiterPerformance[$emp->user_id] ?? null) : null;
                        @endphp
                        <tr>
                            <td class="r365-td"><div class="font-bold text-slate-900">{{ $emp->full_name }}</div><div class="text-xs text-slate-500">{{ $emp->employee_code }} • {{ $emp->shift_type }}</div></td>
                            <td class="r365-td text-xs">{{ $emp->position }}<div class="text-slate-400">{{ $emp->department }}</div></td>
                            <td class="r365-td text-xs">
                                @if($att)
                                    <x-status-badge :status="$att->status" />
                                    <div class="mt-0.5 text-[10px] text-slate-500">{{ $att->clock_in?->format('H:i') }} – {{ $att->clock_out?->format('H:i') ?? 'Active' }}</div>
                                @else
                                    <x-status-badge status="absent" />
                                @endif
                            </td>
                            <td class="r365-td text-right text-xs tabular-nums">{{ $perf ? money($perf->total_sales) . " ({$perf->orders_count})" : '—' }}</td>
                            <td class="r365-td text-right">
                                @if(auth()->user()->hasPermission('staff.manage'))
                                    <form method="POST" action="{{ route('staff.clock', $emp) }}">@csrf
                                        <button type="submit" class="r365-btn-secondary !py-1 !px-2.5 !text-xs">
                                            {{ (!$att || !$att->clock_in) ? 'Clock In' : (!$att->clock_out ? 'Clock Out' : 'Done') }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @if(auth()->user()->hasPermission('staff.manage'))
        <div class="r365-card h-fit p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Register Employee</h3>
            <form method="POST" action="{{ route('staff.employees.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="r365-label">Code</label><input name="employee_code" required placeholder="EMP-011" class="r365-input"></div>
                    <div><label class="r365-label">Shift</label><select name="shift_type" class="r365-input"><option>Morning</option><option>Evening</option><option>Full Time</option></select></div>
                </div>
                <div><label class="r365-label">Full Name</label><input name="full_name" required class="r365-input"></div>
                <div><label class="r365-label">Position</label><input name="position" required class="r365-input"></div>
                <div><label class="r365-label">Department</label><input name="department" value="Operations" required class="r365-input"></div>
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="r365-label">Hire Date</label><input type="date" name="hire_date" value="{{ today()->toDateString() }}" required class="r365-input"></div>
                    <div><label class="r365-label">Salary (LKR)</label><input type="number" name="salary" value="60000" required class="r365-input"></div>
                </div>
                <button type="submit" class="r365-btn-primary w-full">Save Employee</button>
            </form>
        </div>
    @endif
</div>
@endsection
