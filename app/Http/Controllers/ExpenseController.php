<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\AuditLogService;
use App\Services\BranchContextService;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $categories = ExpenseCategory::orderBy('name')->get();
        $expenses = Expense::with(['category', 'creator', 'approver'])
            ->where('branch_id', $branchId)
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('expense_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('expense_date', '<=', $request->date_to))
            ->latest('expense_date')
            ->paginate(20)
            ->withQueryString();

        $totalApproved = (float) Expense::where('branch_id', $branchId)->where('status', 'approved')->sum('amount');
        $totalPending = (float) Expense::where('branch_id', $branchId)->where('status', 'pending')->sum('amount');

        return view('expenses.index', compact('expenses', 'categories', 'totalApproved', 'totalPending'));
    }

    public function store(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'category_id' => ['required', 'exists:expense_categories,id'],
            'title' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer,cheque'],
            'vendor_name' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $path = $request->hasFile('attachment') ? $request->file('attachment')->store('expenses', 'public') : null;

        $exp = Expense::create([
            'expense_number' => SettingService::generateSequence('expenses', 'expense_number', 'EXP'),
            'branch_id' => $branchId,
            'category_id' => $data['category_id'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'amount' => $data['amount'],
            'expense_date' => $data['expense_date'],
            'payment_method' => $data['payment_method'],
            'vendor_name' => $data['vendor_name'] ?? null,
            'attachment_path' => $path,
            'status' => $request->user()->hasPermission('expenses.approve') ? 'approved' : 'pending',
            'approved_by' => $request->user()->hasPermission('expenses.approve') ? Auth::id() : null,
            'approved_at' => $request->user()->hasPermission('expenses.approve') ? now() : null,
            'created_by' => Auth::id(),
        ]);

        AuditLogService::log('created', 'expenses', "Recorded expense {$exp->expense_number}", $exp);
        return back()->with('success', "Expense {$exp->expense_number} recorded.");
    }

    public function approve(Request $request, Expense $expense)
    {
        BranchContextService::assertCanAccess($expense->branch_id, $request->user());
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $expense->update([
            'status' => $data['status'],
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
        AuditLogService::log($data['status'], 'expenses', "Expense {$expense->expense_number} {$data['status']}", $expense);
        return back()->with('success', "Expense marked as {$data['status']}.");
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:expense_categories,name'],
            'code' => ['required', 'string', 'max:25', 'unique:expense_categories,code'],
        ]);
        ExpenseCategory::create([...$data, 'is_active' => true]);
        return back()->with('success', 'Expense category added.');
    }
}
