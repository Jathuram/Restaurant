<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Order;
use App\Services\AuditLogService;
use App\Services\BranchContextService;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $branches = BranchContextService::accessibleBranches($request->user())
            ->loadCount(['tables', 'users']);

        $salesByBranch = Order::where('status', '!=', 'cancelled')
            ->whereIn('branch_id', $branches->pluck('id'))
            ->selectRaw('branch_id, COUNT(*) as orders_count, SUM(grand_total) as total_sales')
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');

        return view('branches.index', compact('branches', 'salesByBranch'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', 'unique:branches,code'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'opening_time' => ['required'],
            'closing_time' => ['required'],
        ]);
        $branch = Branch::create([...$data, 'is_active' => true]);
        AuditLogService::log('created', 'branches', "Created branch {$branch->name}", $branch);
        return back()->with('success', "Branch {$branch->name} created.");
    }

    public function update(Request $request, Branch $branch)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:120'],
            'tax_number' => ['nullable', 'string', 'max:60'],
            'opening_time' => ['required'],
            'closing_time' => ['required'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $branch->update([...$data, 'is_active' => $request->boolean('is_active')]);
        AuditLogService::log('updated', 'branches', "Updated branch {$branch->name}", $branch);
        return back()->with('success', "Branch {$branch->name} updated.");
    }

    public function toggle(Branch $branch)
    {
        $branch->update(['is_active' => !$branch->is_active]);
        AuditLogService::log('toggled', 'branches', "Toggled branch {$branch->name} active status", $branch);
        return back()->with('success', "Branch status updated.");
    }
}
