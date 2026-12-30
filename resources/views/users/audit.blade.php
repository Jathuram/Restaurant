@extends('layouts.app')
@section('title', 'Audit Logs & Login Activity')
@section('content')
<div class="space-y-6">
    <div class="r365-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-bold text-slate-900">System Audit Trail</h2>
            <form method="GET" class="flex gap-2">
                <select name="module" class="r365-input !w-auto !py-1 !text-xs">
                    <option value="">All Modules</option>
                    @foreach($modules as $m)<option value="{{ $m }}" @selected(request('module')===$m)>{{ ucfirst($m) }}</option>@endforeach
                </select>
                <button type="submit" class="r365-btn-secondary !py-1 !text-xs">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50"><tr><th class="r365-th">Time</th><th class="r365-th">User</th><th class="r365-th">Module</th><th class="r365-th">Action</th><th class="r365-th">Description</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($logs as $log)
                        <tr>
                            <td class="r365-td whitespace-nowrap text-slate-500">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="r365-td font-semibold">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="r365-td uppercase text-slate-500">{{ $log->module }}</td>
                            <td class="r365-td font-mono">{{ $log->action }}</td>
                            <td class="r365-td">{{ $log->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $logs->links() }}</div>
    </div>

    <div class="r365-card overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-bold text-slate-900">Recent Login Activity</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50"><tr><th class="r365-th">Email</th><th class="r365-th">IP</th><th class="r365-th">Status</th><th class="r365-th">Time</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($loginActivities as $la)
                        <tr><td class="r365-td font-medium">{{ $la->email }}</td><td class="r365-td">{{ $la->ip_address }}</td><td class="r365-td"><x-status-badge :status="$la->status==='success'?'completed':'cancelled'" /></td><td class="r365-td">{{ $la->logged_in_at?->format('Y-m-d H:i') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
