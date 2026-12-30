<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Order;
use App\Models\StaffShift;
use App\Models\User;
use App\Services\BranchContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $employees = Employee::with(['user.role', 'attendances' => fn ($q) => $q->whereDate('attendance_date', today())])
            ->where('branch_id', $branchId)
            ->orderBy('full_name')
            ->get();

        $shifts = StaffShift::with('employee')
            ->where('branch_id', $branchId)
            ->whereDate('shift_date', '>=', today()->subDays(3))
            ->orderBy('shift_date')
            ->limit(30)
            ->get();

        $waiterPerformance = Order::where('branch_id', $branchId)
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('waiter_id')
            ->select('waiter_id', DB::raw('COUNT(*) as orders_count'), DB::raw('SUM(grand_total) as total_sales'))
            ->groupBy('waiter_id')
            ->get()
            ->keyBy('waiter_id');

        $users = User::with('role')->where('is_active', true)->orderBy('name')->get();

        return view('staff.index', compact('employees', 'shifts', 'waiterPerformance', 'users'));
    }

    public function storeEmployee(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:30', 'unique:employees,employee_code'],
            'full_name' => ['required', 'string', 'max:140'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'position' => ['required', 'string', 'max:80'],
            'department' => ['required', 'string', 'max:60'],
            'hire_date' => ['required', 'date'],
            'salary' => ['required', 'numeric', 'min:0'],
            'shift_type' => ['required', 'string', 'max:40'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);
        Employee::create([...$data, 'branch_id' => $branchId, 'is_active' => true]);
        return back()->with('success', 'Employee registered.');
    }

    public function clockInOut(Request $request, Employee $employee)
    {
        BranchContextService::assertCanAccess($employee->branch_id, $request->user());
        $att = Attendance::firstOrNew([
            'employee_id' => $employee->id,
            'attendance_date' => today(),
        ]);

        if (!$att->exists || !$att->clock_in) {
            $att->branch_id = $employee->branch_id;
            $att->clock_in = now();
            $att->status = now()->hour >= 9 ? 'late' : 'present';
            $att->save();
            return back()->with('success', "{$employee->full_name} clocked in at " . now()->format('H:i'));
        }

        if (!$att->clock_out) {
            $att->clock_out = now();
            $att->worked_minutes = (int) $att->clock_in->diffInMinutes(now());
            $att->save();
            return back()->with('success', "{$employee->full_name} clocked out ({$att->worked_minutes} mins worked).");
        }

        return back()->with('info', "{$employee->full_name} has already clocked out today.");
    }

    public function storeShift(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'shift_date' => ['required', 'date'],
            'start_time' => ['required'],
            'end_time' => ['required'],
        ]);
        StaffShift::create([...$data, 'branch_id' => $branchId, 'status' => 'scheduled']);
        return back()->with('success', 'Shift scheduled.');
    }
}
