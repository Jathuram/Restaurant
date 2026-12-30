<?php

namespace App\Http\Controllers;

use App\Models\DiningArea;
use App\Models\Order;
use App\Models\RestaurantTable;
use App\Services\AuditLogService;
use App\Services\BranchContextService;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TableController extends Controller
{
    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $areas = DiningArea::where('branch_id', $branchId)
            ->with(['tables' => fn ($q) => $q->with('activeOrder.items')->orderBy('table_number')])
            ->orderBy('sort_order')
            ->get();

        $allTables = RestaurantTable::where('branch_id', $branchId)->orderBy('table_number')->get();
        $counts = [
            'total' => $allTables->count(),
            'available' => $allTables->where('status', 'available')->count(),
            'occupied' => $allTables->where('status', 'occupied')->count(),
            'reserved' => $allTables->where('status', 'reserved')->count(),
            'cleaning' => $allTables->where('status', 'cleaning')->count(),
        ];

        return view('tables.index', compact('areas', 'allTables', 'counts', 'branchId'));
    }

    public function storeArea(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'floor_level' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string'],
        ]);
        $area = DiningArea::create([...$data, 'branch_id' => $branchId, 'is_active' => true]);
        AuditLogService::log('created', 'tables', "Created dining area {$area->name}", $area);
        return back()->with('success', "Dining area '{$area->name}' created.");
    }

    public function storeTable(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'dining_area_id' => ['required', 'exists:dining_areas,id'],
            'table_number' => ['required', 'string', 'max:30'],
            'name' => ['nullable', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:40'],
            'shape' => ['required', 'in:square,round,rectangle'],
        ]);

        $exists = RestaurantTable::where('branch_id', $branchId)->where('table_number', $data['table_number'])->exists();
        if ($exists) {
            return back()->withErrors(['table_number' => 'Table number already exists in this branch.']);
        }

        $table = RestaurantTable::create([
            ...$data,
            'branch_id' => $branchId,
            'status' => 'available',
            'qr_token' => Str::random(32),
            'is_active' => true,
        ]);

        AuditLogService::log('created', 'tables', "Created table {$table->table_number}", $table);
        return back()->with('success', "Table {$table->table_number} created.");
    }

    public function updateStatus(Request $request, RestaurantTable $table)
    {
        BranchContextService::assertCanAccess($table->branch_id, $request->user());
        $data = $request->validate(['status' => ['required', 'in:available,occupied,reserved,cleaning,inactive']]);
        $table->update(['status' => $data['status']]);
        return back()->with('success', "Table {$table->table_number} marked as {$data['status']}.");
    }

    public function merge(Request $request)
    {
        $data = $request->validate([
            'primary_table_id' => ['required', 'exists:restaurant_tables,id'],
            'secondary_table_id' => ['required', 'exists:restaurant_tables,id', 'different:primary_table_id'],
        ]);
        $primary = RestaurantTable::findOrFail($data['primary_table_id']);
        $secondary = RestaurantTable::findOrFail($data['secondary_table_id']);
        BranchContextService::assertCanAccess($primary->branch_id, $request->user());
        BranchContextService::assertCanAccess($secondary->branch_id, $request->user());

        $secondary->update(['merged_into_table_id' => $primary->id, 'status' => $primary->status]);
        return back()->with('success', "Table {$secondary->table_number} merged into {$primary->table_number}.");
    }

    public function unmerge(Request $request, RestaurantTable $table)
    {
        BranchContextService::assertCanAccess($table->branch_id, $request->user());
        $table->update(['merged_into_table_id' => null]);
        $table->refreshStatusFromOperations();
        return back()->with('success', "Table {$table->table_number} unmerged.");
    }

    public function qr(Request $request, RestaurantTable $table)
    {
        BranchContextService::assertCanAccess($table->branch_id, $request->user());
        $url = route('online.qr', ['token' => $table->qr_token]);
        $svg = QrCodeService::svg($url, 240);
        return view('tables.qr', compact('table', 'url', 'svg'));
    }

    public function destroy(Request $request, RestaurantTable $table)
    {
        BranchContextService::assertCanAccess($table->branch_id, $request->user());
        if ($table->activeOrder) {
            return back()->with('error', 'Cannot delete a table with an active order.');
        }
        $table->delete();
        return back()->with('success', 'Table removed.');
    }
}
