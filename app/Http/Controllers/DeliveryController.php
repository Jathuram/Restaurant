<?php

namespace App\Http\Controllers;

use App\Models\DeliveryOrder;
use App\Models\DeliveryZone;
use App\Models\User;
use App\Services\BranchContextService;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $deliveries = DeliveryOrder::with(['order', 'zone', 'driver'])
            ->where('branch_id', $branchId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        $zones = DeliveryZone::where('branch_id', $branchId)->orderBy('name')->get();
        $drivers = User::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('delivery.index', compact('deliveries', 'zones', 'drivers'));
    }

    public function storeZone(Request $request)
    {
        $branchId = BranchContextService::activeBranchId($request->user());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'charge' => ['required', 'numeric', 'min:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'estimated_minutes' => ['nullable', 'integer', 'min:5'],
        ]);
        DeliveryZone::create([...$data, 'branch_id' => $branchId, 'is_active' => true]);
        return back()->with('success', 'Delivery zone added.');
    }

    public function update(Request $request, DeliveryOrder $delivery)
    {
        BranchContextService::assertCanAccess($delivery->branch_id, $request->user());
        $data = $request->validate([
            'driver_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', 'in:pending,assigned,picked_up,out_for_delivery,delivered,failed,cancelled'],
            'cod_collected' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'driver_id' => $data['driver_id'] ?? $delivery->driver_id,
            'status' => $data['status'],
        ];
        if (in_array($data['status'], ['picked_up', 'out_for_delivery'], true) && !$delivery->dispatched_at) {
            $updates['dispatched_at'] = now();
        }
        if ($data['status'] === 'delivered') {
            $updates['delivered_at'] = now();
        }
        if ($request->boolean('cod_collected')) {
            $updates['cod_collected'] = true;
            $updates['cod_settled_at'] = now();
        }

        $delivery->update($updates);
        return back()->with('success', 'Delivery order updated.');
    }
}
