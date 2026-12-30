<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\LoginActivity;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $roleOrderSql = "CASE roles.name
            WHEN 'Super Administrator' THEN 1
            WHEN 'Restaurant Owner' THEN 2
            WHEN 'Branch Manager' THEN 3
            WHEN 'Inventory Manager' THEN 4
            WHEN 'Chef' THEN 5
            WHEN 'Cashier' THEN 6
            WHEN 'Waiter' THEN 7
            WHEN 'Customer' THEN 99
            ELSE 8
        END";

        $users = User::with(['role', 'defaultBranch', 'branches'])
            ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
            ->select('users.*')
            ->when($request->filled('search'), fn ($q) => $q->where(function ($s) use ($request) {
                $s->where('users.name', 'like', "%{$request->search}%")
                    ->orWhere('users.email', 'like', "%{$request->search}%");
            }))
            ->when($request->filled('role_id'), fn ($q) => $q->where('users.role_id', $request->role_id))
            ->orderByRaw($roleOrderSql)
            ->orderBy('users.name')
            ->paginate(20)
            ->withQueryString();

        $roles = Role::with('permissions')->orderByRaw($roleOrderSql)->orderBy('name')->get();
        $permissions = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');
        $branches = Branch::orderBy('name')->get();

        return view('users.index', compact('users', 'roles', 'permissions', 'branches'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'exists:roles,id'],
            'default_branch_id' => ['nullable', 'exists:branches,id'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['exists:branches,id'],
            'password' => ['required', 'min:8'],
            'pin_code' => ['nullable', 'string', 'max:10'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role_id' => $data['role_id'],
            'default_branch_id' => $data['default_branch_id'] ?? null,
            'password' => Hash::make($data['password']),
            'pin_code' => $data['pin_code'] ?? null,
            'is_active' => true,
        ]);

        $branchIds = $data['branch_ids'] ?? array_filter([$data['default_branch_id'] ?? null]);
        if (!empty($branchIds)) {
            $sync = [];
            foreach ($branchIds as $bid) {
                $sync[$bid] = ['is_primary' => (int) $bid === (int) ($data['default_branch_id'] ?? 0)];
            }
            $user->branches()->sync($sync);
        }

        AuditLogService::log('created', 'users', "Created user {$user->email}", $user);
        return back()->with('success', "User {$user->name} created.");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'exists:roles,id'],
            'default_branch_id' => ['nullable', 'exists:branches,id'],
            'branch_ids' => ['nullable', 'array'],
            'password' => ['nullable', 'min:8'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role_id' => $data['role_id'],
            'default_branch_id' => $data['default_branch_id'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
        if (!empty($data['password'])) {
            $updates['password'] = Hash::make($data['password']);
        }
        $user->update($updates);

        if (isset($data['branch_ids'])) {
            $sync = [];
            foreach ($data['branch_ids'] as $bid) {
                $sync[$bid] = ['is_primary' => (int) $bid === (int) ($data['default_branch_id'] ?? 0)];
            }
            $user->branches()->sync($sync);
        }

        AuditLogService::log('updated', 'users', "Updated user {$user->email}", $user);
        return back()->with('success', "User {$user->name} updated.");
    }

    public function toggle(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        $user->update(['is_active' => !$user->is_active]);
        AuditLogService::log('toggled', 'users', "Set {$user->email} active=" . ($user->is_active ? '1' : '0'), $user);
        return back()->with('success', 'User status updated.');
    }

    public function updateRolePermissions(Request $request, Role $role)
    {
        if ($role->slug === 'super_admin') {
            return back()->with('error', 'Super Administrator always retains all permissions.');
        }
        $data = $request->validate(['permission_ids' => ['nullable', 'array'], 'permission_ids.*' => ['exists:permissions,id']]);
        $role->permissions()->sync($data['permission_ids'] ?? []);
        AuditLogService::log('permissions_updated', 'security', "Updated permissions for role {$role->name}", $role);
        return back()->with('success', "Permissions updated for {$role->name}.");
    }

    public function auditLogs(Request $request)
    {
        $logs = AuditLog::with(['user', 'branch'])
            ->when($request->filled('module'), fn ($q) => $q->where('module', $request->module))
            ->when($request->filled('search'), fn ($q) => $q->where('description', 'like', "%{$request->search}%"))
            ->latest('created_at')
            ->paginate(30)
            ->withQueryString();

        $loginActivities = LoginActivity::with('user')->latest('id')->limit(30)->get();
        $modules = AuditLog::distinct()->pluck('module')->sort()->values();

        return view('users.audit', compact('logs', 'loginActivities', 'modules'));
    }
}
