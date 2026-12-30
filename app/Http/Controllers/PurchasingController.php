<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceivedNote;
use App\Models\GoodsReceivedNoteItem;
use App\Models\Ingredient;
use App\Models\MeasurementUnit;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\AuditLogService;
use App\Services\BranchContextService;
use App\Services\InventoryService;
use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchasingController extends Controller
{
    public function __construct(private InventoryService $inventoryService) {}

    public function suppliers()
    {
        $suppliers = Supplier::withCount('purchaseOrders')->orderBy('name')->paginate(20);
        return view('purchasing.suppliers', compact('suppliers'));
    }

    public function storeSupplier(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
            'payment_terms' => ['nullable', 'string', 'max:80'],
        ]);
        $supplier = Supplier::create([...$data, 'is_active' => true]);
        AuditLogService::log('created', 'purchasing', "Created supplier {$supplier->name}", $supplier);
        return back()->with('success', "Supplier '{$supplier->name}' added.");
    }

    public function storeSupplierPayment(Request $request, Supplier $supplier)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,bank_transfer,cheque,card'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['required', 'date'],
            'purchase_order_id' => ['nullable', 'exists:purchase_orders,id'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($supplier, $branchId, $data) {
            SupplierPayment::create([
                'payment_number' => SettingService::generateSequence('supplier_payments', 'payment_number', 'SPAY'),
                'supplier_id' => $supplier->id,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'branch_id' => $branchId,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference_number' => $data['reference_number'] ?? null,
                'paid_at' => $data['paid_at'],
                'notes' => $data['notes'] ?? null,
                'paid_by' => Auth::id(),
            ]);

            $supplier->update(['outstanding_balance' => max(0, (float) $supplier->outstanding_balance - (float) $data['amount'])]);

            if (!empty($data['purchase_order_id'])) {
                $po = PurchaseOrder::find($data['purchase_order_id']);
                if ($po) {
                    $paid = (float) $po->paid_amount + (float) $data['amount'];
                    $po->update([
                        'paid_amount' => $paid,
                        'payment_status' => $paid >= (float) $po->total_amount ? 'paid' : 'partial',
                    ]);
                }
            }
        });

        return back()->with('success', 'Supplier payment recorded.');
    }

    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $purchaseOrders = PurchaseOrder::with(['supplier', 'items.ingredient', 'items.unit', 'grns'])
            ->where('branch_id', $branchId)
            ->latest()
            ->paginate(20);
        $grns = GoodsReceivedNote::with(['supplier', 'purchaseOrder', 'receiver'])
            ->where('branch_id', $branchId)
            ->latest()
            ->limit(15)
            ->get();
        $returns = PurchaseReturn::with(['supplier', 'grn', 'items.ingredient', 'items.unit', 'creator'])
            ->where('branch_id', $branchId)
            ->latest()
            ->limit(15)
            ->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $ingredients = Ingredient::with('baseUnit')->where('is_active', true)->orderBy('name')->get();
        $units = MeasurementUnit::orderBy('name')->get();

        return view('purchasing.index', compact('purchaseOrders', 'grns', 'returns', 'suppliers', 'ingredients', 'units'));
    }

    public function storePo(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => ['required', 'exists:ingredients,id'],
            'items.*.unit_id' => ['required', 'exists:measurement_units,id'],
            'items.*.quantity_ordered' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($branchId, $data) {
            $subtotal = 0;
            foreach ($data['items'] as $row) {
                $subtotal += (float) $row['quantity_ordered'] * (float) $row['unit_cost'];
            }

            $po = PurchaseOrder::create([
                'po_number' => SettingService::generateSequence('purchase_orders', 'po_number', 'PO'),
                'branch_id' => $branchId,
                'supplier_id' => $data['supplier_id'],
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'status' => 'pending_approval',
                'subtotal' => round($subtotal, 2),
                'total_amount' => round($subtotal, 2),
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($data['items'] as $row) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'ingredient_id' => $row['ingredient_id'],
                    'unit_id' => $row['unit_id'],
                    'quantity_ordered' => $row['quantity_ordered'],
                    'unit_cost' => $row['unit_cost'],
                    'total_cost' => round((float) $row['quantity_ordered'] * (float) $row['unit_cost'], 2),
                ]);
            }
        });

        return back()->with('success', 'Purchase order created and awaiting approval.');
    }

    public function approvePo(Request $request, PurchaseOrder $purchaseOrder)
    {
        BranchContextService::assertCanAccess($purchaseOrder->branch_id, $request->user());
        $purchaseOrder->update(['status' => 'approved', 'approved_by' => Auth::id(), 'approved_at' => now()]);
        return back()->with('success', "PO {$purchaseOrder->po_number} approved.");
    }

    public function receivePo(Request $request, PurchaseOrder $purchaseOrder)
    {
        BranchContextService::assertCanAccess($purchaseOrder->branch_id, $request->user());
        $data = $request->validate([
            'supplier_invoice_number' => ['nullable', 'string', 'max:80'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        try {
            DB::transaction(function () use ($purchaseOrder, $data) {
                $purchaseOrder->load('items.ingredient', 'supplier');
                if ($purchaseOrder->status === 'received') {
                    throw new \RuntimeException('This purchase order has already been fully received.');
                }

                $grn = GoodsReceivedNote::create([
                    'grn_number' => SettingService::generateSequence('goods_received_notes', 'grn_number', 'GRN'),
                    'purchase_order_id' => $purchaseOrder->id,
                    'branch_id' => $purchaseOrder->branch_id,
                    'supplier_id' => $purchaseOrder->supplier_id,
                    'supplier_invoice_number' => $data['supplier_invoice_number'] ?? null,
                    'received_date' => today(),
                    'total_amount' => 0,
                    'received_by' => Auth::id(),
                ]);

                $total = 0;
                foreach ($purchaseOrder->items as $item) {
                    $qtyToReceive = max(0, (float) $item->quantity_ordered - (float) $item->quantity_received);
                    if ($qtyToReceive <= 0) {
                        continue;
                    }

                    $lineCost = round($qtyToReceive * (float) $item->unit_cost, 2);
                    $batchNo = 'GRN-' . now()->format('ymd') . '-' . $item->id;

                    GoodsReceivedNoteItem::create([
                        'goods_received_note_id' => $grn->id,
                        'purchase_order_item_id' => $item->id,
                        'ingredient_id' => $item->ingredient_id,
                        'unit_id' => $item->unit_id,
                        'quantity_received' => $qtyToReceive,
                        'unit_cost' => $item->unit_cost,
                        'batch_number' => $batchNo,
                        'expiry_date' => $data['expiry_date'] ?? null,
                        'total_cost' => $lineCost,
                    ]);

                    $baseQty = $this->inventoryService->convertUnit($qtyToReceive, $item->unit_id, $item->ingredient->base_unit_id);
                    $costPerBase = $baseQty > 0 ? ($lineCost / $baseQty) : (float) $item->ingredient->unit_cost;

                    $this->inventoryService->adjustStock(
                        $purchaseOrder->branch_id,
                        $item->ingredient_id,
                        $baseQty,
                        'purchase_receive',
                        $costPerBase,
                        GoodsReceivedNote::class,
                        $grn->id,
                        "grn:{$grn->id}:item:{$item->id}",
                        "Received via {$grn->grn_number} (PO: {$purchaseOrder->po_number})",
                        $batchNo,
                        $data['expiry_date'] ?? null
                    );

                    $item->update(['quantity_received' => $item->quantity_ordered]);
                    $total += $lineCost;
                }

                $grn->update(['total_amount' => round($total, 2)]);
                $purchaseOrder->update(['status' => 'received']);
                $purchaseOrder->supplier->increment('outstanding_balance', round($total, 2));
            });

            return back()->with('success', 'Goods received (GRN created) and inventory stock updated automatically.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeReturn(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'goods_received_note_id' => ['nullable', 'exists:goods_received_notes,id'],
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'unit_id' => ['required', 'exists:measurement_units,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $ret = DB::transaction(function () use ($branchId, $data) {
                $ing = Ingredient::findOrFail($data['ingredient_id']);
                $baseQty = $this->inventoryService->convertUnit((float) $data['quantity'], (int) $data['unit_id'], $ing->base_unit_id);
                $total = round((float) $data['quantity'] * (float) $data['unit_cost'], 2);

                $ret = PurchaseReturn::create([
                    'return_number' => SettingService::generateSequence('purchase_returns', 'return_number', 'PRT'),
                    'branch_id' => $branchId,
                    'supplier_id' => $data['supplier_id'],
                    'goods_received_note_id' => $data['goods_received_note_id'] ?? null,
                    'return_date' => today(),
                    'total_amount' => $total,
                    'reason' => $data['reason'],
                    'created_by' => Auth::id(),
                ]);

                PurchaseReturnItem::create([
                    'purchase_return_id' => $ret->id,
                    'ingredient_id' => $ing->id,
                    'unit_id' => $data['unit_id'],
                    'quantity' => $data['quantity'],
                    'unit_cost' => $data['unit_cost'],
                    'total_cost' => $total,
                ]);

                $this->inventoryService->adjustStock(
                    $branchId, $ing->id, -$baseQty, 'return_to_supplier', (float) $ing->unit_cost,
                    PurchaseReturn::class, $ret->id, "prt:{$ret->id}:{$ing->id}", "Returned to supplier: {$data['reason']}"
                );

                $supplier = Supplier::find($data['supplier_id']);
                if ($supplier) {
                    $supplier->update(['outstanding_balance' => max(0, (float) $supplier->outstanding_balance - $total)]);
                }

                AuditLogService::log('purchase_return', 'purchasing', "Purchase return {$ret->return_number} ({$total})", $ret);
                return $ret;
            });

            return back()->with('success', "Purchase return {$ret->return_number} recorded, stock deducted, and supplier balance adjusted.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
