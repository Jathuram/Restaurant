@extends('layouts.app')
@section('title', 'Users & Roles')
@section('content')
<div x-data="{ tab: 'users' }" class="space-y-5">
    <div class="flex gap-2">
        <button @click="tab = 'users'" :class="tab==='users' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200'" class="rounded-lg px-4 py-2 text-xs font-bold">Users</button>
        <button @click="tab = 'roles'" :class="tab==='roles' ? 'bg-slate-900 text-white' : 'bg-white text-slate-700 border border-slate-200'" class="rounded-lg px-4 py-2 text-xs font-bold">Role Permissions Matrix</button>
    </div>

    <div x-show="tab==='users'" class="grid gap-6 lg:grid-cols-3">
        <div class="r365-card min-w-0 overflow-hidden lg:col-span-2">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50"><tr><th class="r365-th">User</th><th class="r365-th">Role</th><th class="r365-th">Branch</th><th class="r365-th">Status</th><th class="r365-th text-right">Action</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($users as $u)
                            <tr>
                                <td class="r365-td"><div class="font-bold text-slate-900">{{ $u->name }}</div><div class="text-xs text-slate-500">{{ $u->email }}</div></td>
                                <td class="r365-td text-xs font-semibold">{{ $u->role?->name }}</td>
                                <td class="r365-td text-xs">{{ $u->defaultBranch?->name ?? 'All' }}</td>
                                <td class="r365-td"><x-status-badge :status="$u->is_active ? 'active' : 'inactive'" /></td>
                                <td class="r365-td text-right">
                                    <form method="POST" action="{{ route('users.toggle', $u) }}">@csrf
                                        <button type="submit" class="text-xs font-semibold text-orange-600 hover:underline">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $users->links() }}</div>
        </div>
        <div class="r365-card h-fit p-5">
            <h3 class="mb-3 text-sm font-bold text-slate-900">Create User</h3>
            <form method="POST" action="{{ route('users.store') }}" class="space-y-3">
                @csrf
                <div><label class="r365-label">Name</label><input name="name" required class="r365-input"></div>
                <div><label class="r365-label">Email</label><input type="email" name="email" required class="r365-input"></div>
                <div><label class="r365-label">Password</label><input type="password" name="password" required class="r365-input"></div>
                <div><label class="r365-label">Role</label><select name="role_id" class="r365-input">@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select></div>
                <div><label class="r365-label">Default Branch</label><select name="default_branch_id" class="r365-input">@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                <button type="submit" class="r365-btn-primary w-full">Create User</button>
            </form>
        </div>
    </div>

    <div x-show="tab==='roles'" x-cloak class="grid gap-4 md:grid-cols-2">
        @foreach($roles as $role)
            <div class="r365-card p-5">
                <form method="POST" action="{{ route('roles.permissions', $role) }}">
                    @csrf @method('PUT')
                    <div class="mb-3 flex items-center justify-between">
                        <div><h3 class="text-sm font-bold text-slate-900">{{ $role->name }}</h3><p class="text-xs text-slate-500">{{ $role->description }}</p></div>
                        @if($role->slug !== 'super_admin')<button type="submit" class="r365-btn-primary !py-1 !px-3 !text-xs">Save</button>@endif
                    </div>
                    <div class="max-h-60 space-y-2 overflow-y-auto text-xs">
                        @foreach($permissions as $mod => $perms)
                            <div class="rounded-lg bg-slate-50 p-2">
                                <div class="mb-1 font-bold uppercase text-slate-500">{{ $mod }}</div>
                                <div class="grid grid-cols-2 gap-1">
                                    @foreach($perms as $p)
                                        <label class="flex items-center gap-1.5">
                                            <input type="checkbox" name="permission_ids[]" value="{{ $p->id }}" @checked($role->permissions->contains('id', $p->id)) @disabled($role->slug==='super_admin') class="rounded text-orange-500">
                                            <span>{{ $p->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
