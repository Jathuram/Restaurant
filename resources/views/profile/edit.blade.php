@extends('layouts.app')
@section('title', 'Profile & Security')
@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <div class="r365-card p-6">
        <h2 class="text-base font-bold text-slate-900">Personal Details</h2>
        <form method="POST" action="{{ route('profile.update') }}" class="mt-4 space-y-4">
            @csrf @method('PUT')
            <div><label class="r365-label">Full Name</label><input name="name" value="{{ old('name', $user->name) }}" required class="r365-input"></div>
            <div><label class="r365-label">Email</label><input value="{{ $user->email }}" disabled class="r365-input bg-slate-100"></div>
            <div><label class="r365-label">Phone</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="r365-input"></div>
            <div><label class="r365-label">Role</label><input value="{{ $user->role?->name }}" disabled class="r365-input bg-slate-100"></div>
            <button type="submit" class="r365-btn-primary">Save Changes</button>
        </form>
    </div>

    <div class="r365-card p-6">
        <h2 class="text-base font-bold text-slate-900">Change Password</h2>
        <form method="POST" action="{{ route('profile.password') }}" class="mt-4 space-y-4">
            @csrf @method('PUT')
            <div><label class="r365-label">Current Password</label><input type="password" name="current_password" required class="r365-input"></div>
            <div><label class="r365-label">New Password</label><input type="password" name="password" required class="r365-input"></div>
            <div><label class="r365-label">Confirm New Password</label><input type="password" name="password_confirmation" required class="r365-input"></div>
            <button type="submit" class="r365-btn-primary">Update Password</button>
        </form>
    </div>

    <div class="r365-card p-6">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Active Sessions ({{ $sessions->count() }})</h2>
            <form method="POST" action="{{ route('profile.sessions.revoke') }}">@csrf
                <button type="submit" class="r365-btn-secondary !py-1.5 !text-xs">Sign Out Other Devices</button>
            </form>
        </div>
        <div class="mt-4 divide-y divide-slate-100">
            @foreach($sessions as $s)
                <div class="py-2.5 text-xs">
                    <div class="font-semibold text-slate-800">{{ $s->ip_address }} @if($s->id === session()->getId())<span class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-700">Current</span>@endif</div>
                    <div class="truncate text-slate-500">{{ $s->user_agent }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="r365-card p-6">
        <h2 class="text-base font-bold text-slate-900">Recent Login Activity</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead><tr class="border-b border-slate-200 text-slate-500"><th class="pb-2">Time</th><th class="pb-2">IP</th><th class="pb-2">Status</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($activities as $a)
                        <tr>
                            <td class="py-2 text-slate-700">{{ $a->logged_in_at?->format('Y-m-d H:i') }}</td>
                            <td class="py-2 text-slate-500">{{ $a->ip_address }}</td>
                            <td class="py-2"><x-status-badge :status="$a->status === 'success' ? 'completed' : 'cancelled'" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
