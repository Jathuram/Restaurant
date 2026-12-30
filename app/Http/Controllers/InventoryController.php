<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Models\InventoryBatch;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\MeasurementUnit;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\UnitConversion;
use App\Services\AuditLogService;
use App\Services\BranchContextService;
use App\Services\InventoryService;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $categories = IngredientCategory::orderBy('name')->get();
        $units = MeasurementUnit::orderBy('unit_type')->orderBy('name')->get();
        $conversions = UnitConversion::with(['fromUnit', 'toUnit'])->get();

        $ingredientsQuery = Ingredient::with(['category', 'baseUnit', 'stocks' => fn ($q) => $q->where('branch_id', $branchId)])
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', "%{$request->search}%")->orWhere('sku', 'like', "%{$request->search}%")));

        if ($request->query('filter') === 'low_stock') {
            $ingredientsQuery->whereHas('stocks', fn ($q) => $q->where('branch_id', $branchId)->whereColumn('inventory_stocks.quantity', '<=', 'ingredients.minimum_stock'));
        }

        $ingredients = $ingredientsQuery->orderBy('name')->paginate(25)->withQueryString();

        $totalValuation = (float) InventoryStock::where('branch_id', $branchId)->sum(DB::raw('quantity * average_cost'));
        $lowStockCount = InventoryStock::where('branch_id', $branchId)
            ->whereHas('ingredient', fn ($q) => $q->whereColumn('inventory_stocks.quantity', '<=', 'ingredients.minimum_stock'))
            ->count();
        $expiringBatches = InventoryBatch::with('ingredient.baseUnit')
            ->where('branch_id', $branchId)
            ->where('status', 'active')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', today()->addDays(14))
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        $movements = InventoryMovement::with(['ingredient.baseUnit', 'creator'])
            ->where('branch_id', $branchId)
            ->latest('created_at')
            ->limit(30)
            ->get();

        return view('inventory.index', compact(
            'ingredients', 'categories', 'units', 'conversions', 'totalValuation',
            'lowStockCount', 'expiringBatches', 'movements', 'branchId'
        ));
    }

    public function storeIngredient(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'category_id' => ['required', 'exists:ingredient_categories,id'],
            'base_unit_id' => ['required', 'exists:measurement_units,id'],
            'sku' => ['required', 'string', 'max:40', 'unique:ingredients,sku'],
            'name' => ['required', 'string', 'max:140'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'minimum_stock' => ['required', 'numeric', 'min:0'],
            'reorder_quantity' => ['nullable', 'numeric', 'min:0'],
            'opening_stock' => ['nullable', 'numeric', 'min:0'],
            'track_expiry' => ['nullable', 'boolean'],
        ]);

        $ing = Ingredient::create([
            'category_id' => $data['category_id'],
            'base_unit_id' => $data['base_unit_id'],
            'sku' => $data['sku'],
            'name' => $data['name'],
            'unit_cost' => $data['unit_cost'],
            'minimum_stock' => $data['minimum_stock'],
            'reorder_quantity' => $data['reorder_quantity'] ?? 0,
            'track_expiry' => $request->boolean('track_expiry'),
            'is_active' => true,
        ]);

        if ((float) ($data['opening_stock'] ?? 0) > 0) {
            $this->inventoryService->adjustStock(
                $branchId, $ing->id, (float) $data['opening_stock'], 'opening',
                (float) $data['unit_cost'], null, null, null, 'Initial opening stock'
            );
        }

        AuditLogService::log('created', 'inventory', "Created ingredient {$ing->name}", $ing);
        return back()->with('success', "Ingredient '{$ing->name}' registered.");
    }

    public function adjust(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'unit_id' => ['required', 'exists:measurement_units,id'],
            'type' => ['required', 'in:adjustment_in,adjustment_out,wastage,damaged,expired,opening'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'batch_number' => ['nullable', 'string', 'max:60'],
            'expiry_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $ing = Ingredient::findOrFail($data['ingredient_id']);
            $baseQty = $this->inventoryService->convertUnit((float) $data['quantity'], (int) $data['unit_id'], $ing->base_unit_id);
            $signed = in_array($data['type'], ['adjustment_out', 'wastage', 'damaged', 'expired'], true) ? -$baseQty : $baseQty;

            $this->inventoryService->adjustStock(
                $branchId,
                $ing->id,
                $signed,
                $data['type'],
                $data['unit_cost'] !== null ? (float) $data['unit_cost'] : null,
                null,
                null,
                null,
                $data['notes'] ?? null,
                $data['batch_number'] ?? null,
                $data['expiry_date'] ?? null
            );

            AuditLogService::log('stock_adjusted', 'inventory', "{$data['type']} on {$ing->name} ({$signed})", $ing);
            return back()->with('success', 'Inventory stock updated and recorded in ledger.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function transfers(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $transfers = StockTransfer::with(['fromBranch', 'toBranch', 'items.ingredient.baseUnit', 'items.unit', 'creator'])
            ->where(fn ($q) => $q->where('from_branch_id', $branchId)->orWhere('to_branch_id', $branchId))
            ->latest()
            ->paginate(20);
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $ingredients = Ingredient::with('baseUnit')->where('is_active', true)->orderBy('name')->get();
        $units = MeasurementUnit::orderBy('name')->get();

        return view('inventory.transfers', compact('transfers', 'branches', 'ingredients', 'units', 'branchId'));
    }

    public function storeTransfer(Request $request)
    {
        $data = $request->validate([
            'from_branch_id' => ['required', 'exists:branches,id'],
            'to_branch_id' => ['required', 'exists:branches,id', 'different:from_branch_id'],
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'unit_id' => ['required', 'exists:measurement_units,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        BranchContextService::assertCanAccess((int) $data['from_branch_id'], $request->user());

        DB::transaction(function () use ($data) {
            $ing = Ingredient::findOrFail($data['ingredient_id']);
            $transfer = StockTransfer::create([
                'transfer_number' => SettingService::generateSequence('stock_transfers', 'transfer_number', 'TRF'),
                'from_branch_id' => $data['from_branch_id'],
                'to_branch_id' => $data['to_branch_id'],
                'status' => 'dispatched',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
                'approved_by' => Auth::id(),
                'dispatched_at' => now(),
            ]);

            StockTransferItem::create([
                'stock_transfer_id' => $transfer->id,
                'ingredient_id' => $ing->id,
                'unit_id' => $data['unit_id'],
                'quantity' => $data['quantity'],
                'unit_cost' => $ing->unit_cost,
            ]);

            $baseQty = $this->inventoryService->convertUnit((float) $data['quantity'], (int) $data['unit_id'], $ing->base_unit_id);
            $this->inventoryService->adjustStock(
                (int) $data['from_branch_id'], $ing->id, -$baseQty, 'transfer_out', (float) $ing->unit_cost,
                StockTransfer::class, $transfer->id, "trf:{$transfer->id}:out:{$ing->id}", "Transfer {$transfer->transfer_number} dispatched"
            );
        });

        return back()->with('success', 'Stock transfer created and dispatched.');
    }

    public function receiveTransfer(Request $request, StockTransfer $transfer)
    {
        BranchContextService::assertCanAccess($transfer->to_branch_id, $request->user());
        if ($transfer->status === 'received') {
            return back()->with('error', 'Transfer already received.');
        }

        DB::transaction(function () use ($transfer) {
            $transfer->load('items.ingredient');
            foreach ($transfer->items as $item) {
                $baseQty = $this->inventoryService->convertUnit((float) $item->quantity, $item->unit_id, $item->ingredient->base_unit_id);
                $this->inventoryService->adjustStock(
                    $transfer->to_branch_id, $item->ingredient_id, $baseQty, 'transfer_in', (float) $item->unit_cost,
                    StockTransfer::class, $transfer->id, "trf:{$transfer->id}:in:{$item->ingredient_id}", "Transfer {$transfer->transfer_number} received"
                );
            }
            $transfer->update(['status' => 'received', 'received_by' => Auth::id(), 'received_at' => now()]);
        });

        return back()->with('success', "Transfer {$transfer->transfer_number} received and stock updated.");
    }
}
