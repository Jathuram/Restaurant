<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\InventoryBatch;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Order;
use App\Models\Recipe;
use App\Models\UnitConversion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function convertUnit(float $quantity, int $fromUnitId, int $toUnitId): float
    {
        if ($fromUnitId === $toUnitId) {
            return $quantity;
        }

        $direct = UnitConversion::where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->first();
        if ($direct) {
            return $quantity * (float) $direct->factor;
        }

        $inverse = UnitConversion::where('from_unit_id', $toUnitId)
            ->where('to_unit_id', $fromUnitId)
            ->first();
        if ($inverse && (float) $inverse->factor > 0) {
            return $quantity / (float) $inverse->factor;
        }

        // Try two-hop through common base unit
        $fromLinks = UnitConversion::where('from_unit_id', $fromUnitId)->get();
        foreach ($fromLinks as $link) {
            $second = UnitConversion::where('from_unit_id', $link->to_unit_id)
                ->where('to_unit_id', $toUnitId)
                ->first();
            if ($second) {
                return $quantity * (float) $link->factor * (float) $second->factor;
            }
        }

        throw new \RuntimeException("No unit conversion found from unit #{$fromUnitId} to unit #{$toUnitId}.");
    }

    public function adjustStock(
        int $branchId,
        int $ingredientId,
        float $signedBaseQty,
        string $type,
        ?float $unitCost = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $idempotencyKey = null,
        ?string $notes = null,
        ?string $batchNumber = null,
        ?string $expiryDate = null,
    ): ?InventoryMovement {
        if ($idempotencyKey && InventoryMovement::where('idempotency_key', $idempotencyKey)->exists()) {
            return null; // Already processed — prevent duplicate stock mutation
        }

        return DB::transaction(function () use (
            $branchId, $ingredientId, $signedBaseQty, $type, $unitCost,
            $referenceType, $referenceId, $idempotencyKey, $notes, $batchNumber, $expiryDate
        ) {
            $ingredient = Ingredient::findOrFail($ingredientId);
            $effectiveCost = $unitCost ?? (float) $ingredient->unit_cost;

            $stock = InventoryStock::firstOrCreate(
                ['branch_id' => $branchId, 'ingredient_id' => $ingredientId],
                ['quantity' => 0, 'average_cost' => $effectiveCost]
            );
            $stock = InventoryStock::whereKey($stock->id)->lockForUpdate()->first();

            $oldQty = (float) $stock->quantity;
            $newQty = $oldQty + $signedBaseQty;

            if ($signedBaseQty > 0 && $effectiveCost > 0) {
                $totalOldValue = max(0, $oldQty) * (float) $stock->average_cost;
                $totalNewValue = $signedBaseQty * $effectiveCost;
                $divisor = max(0.0001, max(0, $oldQty) + $signedBaseQty);
                $stock->average_cost = round(($totalOldValue + $totalNewValue) / $divisor, 4);
                $ingredient->update(['unit_cost' => $effectiveCost]);
            }

            $stock->quantity = round($newQty, 4);
            $stock->save();

            $batchId = null;
            if ($signedBaseQty > 0 && ($batchNumber || $expiryDate || $ingredient->track_expiry)) {
                $batch = InventoryBatch::create([
                    'branch_id' => $branchId,
                    'ingredient_id' => $ingredientId,
                    'batch_number' => $batchNumber ?: ('BAT-' . now()->format('ymd') . '-' . rand(100, 999)),
                    'quantity_received' => $signedBaseQty,
                    'quantity_remaining' => $signedBaseQty,
                    'unit_cost' => $effectiveCost,
                    'received_date' => today(),
                    'expiry_date' => $expiryDate,
                    'status' => 'active',
                ]);
                $batchId = $batch->id;
            } elseif ($signedBaseQty < 0) {
                $remainingToTake = abs($signedBaseQty);
                $batches = InventoryBatch::where('branch_id', $branchId)
                    ->where('ingredient_id', $ingredientId)
                    ->where('status', 'active')
                    ->where('quantity_remaining', '>', 0)
                    ->orderByRaw('expiry_date IS NULL, expiry_date ASC, received_date ASC')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    if ($remainingToTake <= 0) {
                        break;
                    }
                    $take = min($remainingToTake, (float) $batch->quantity_remaining);
                    $batch->quantity_remaining = round((float) $batch->quantity_remaining - $take, 4);
                    if ($batch->quantity_remaining <= 0) {
                        $batch->status = 'depleted';
                    }
                    $batch->save();
                    $batchId = $batch->id;
                    $remainingToTake -= $take;
                }
            }

            $movement = InventoryMovement::create([
                'branch_id' => $branchId,
                'ingredient_id' => $ingredientId,
                'batch_id' => $batchId,
                'type' => $type,
                'quantity' => round($signedBaseQty, 4),
                'unit_cost' => round($effectiveCost, 4),
                'balance_after' => round($newQty, 4),
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'idempotency_key' => $idempotencyKey,
                'notes' => $notes,
                'created_by' => Auth::id(),
                'created_at' => now(),
            ]);

            if ($signedBaseQty < 0 && $newQty <= (float) $ingredient->minimum_stock) {
                NotificationService::notify(
                    'low_stock',
                    'Low Stock Alert: ' . $ingredient->name,
                    sprintf(
                        '%s is down to %s %s (min: %s).',
                        $ingredient->name,
                        number_format($newQty, 2),
                        $ingredient->baseUnit?->symbol ?? '',
                        number_format((float) $ingredient->minimum_stock, 2)
                    ),
                    route('inventory.index', ['filter' => 'low_stock']),
                    'warning',
                    $branchId
                );
            }

            return $movement;
        });
    }

    public function deductForOrder(Order $order): bool
    {
        return DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->with(['items.menuItem'])->first();
            if (!$locked || $locked->stock_deducted_at !== null) {
                return false; // Already deducted — strictly idempotent!
            }

            $deductedAny = false;
            foreach ($locked->items as $item) {
                if ($item->status === 'cancelled' || !$item->menu_item_id) {
                    continue;
                }

                // Auto-deduct packaged retail stock if enabled on this menu item
                $menuItem = $item->menuItem;
                if ($menuItem && $menuItem->track_retail_stock) {
                    $newQty = max(0, round((float) $menuItem->stock_quantity - (float) $item->quantity, 2));
                    $menuItem->update(['stock_quantity' => $newQty]);
                    if ($newQty <= (float) $menuItem->low_stock_threshold) {
                        NotificationService::notify(
                            'low_stock',
                            ($newQty <= 0 ? 'Sold Out: ' : 'Low Retail Stock: ') . $menuItem->name,
                            sprintf('%s is down to %s %s.', $menuItem->name, number_format($newQty, 0), $menuItem->stock_unit),
                            route('inventory.retail', ['filter' => $newQty <= 0 ? 'sold_out' : 'low']),
                            $newQty <= 0 ? 'danger' : 'warning',
                            $locked->branch_id
                        );
                    }
                    $deductedAny = true;
                }

                $recipe = Recipe::with(['ingredients.ingredient'])
                    ->where('menu_item_id', $item->menu_item_id)
                    ->where('is_active', true)
                    ->when($item->menu_variation_id, function ($q) use ($item) {
                        $q->where(function ($sub) use ($item) {
                            $sub->where('menu_variation_id', $item->menu_variation_id)
                                ->orWhereNull('menu_variation_id');
                        })->orderByRaw('menu_variation_id IS NULL');
                    })
                    ->first();

                if (!$recipe) {
                    continue;
                }

                $yield = max(0.01, (float) $recipe->yield_quantity);
                foreach ($recipe->ingredients as $ri) {
                    $wastageFactor = 1 + ((float) $ri->wastage_percent / 100);
                    $qtyInRecipeUnit = ((float) $ri->quantity / $yield) * (float) $item->quantity * $wastageFactor;
                    $baseQty = $this->convertUnit($qtyInRecipeUnit, $ri->unit_id, $ri->ingredient->base_unit_id);

                    $key = sprintf('order:%d:item:%d:ing:%d:deduct', $locked->id, $item->id, $ri->ingredient_id);
                    $this->adjustStock(
                        $locked->branch_id,
                        $ri->ingredient_id,
                        -$baseQty,
                        'sale_deduction',
                        (float) $ri->ingredient->unit_cost,
                        Order::class,
                        $locked->id,
                        $key,
                        "Auto-deducted for Order {$locked->order_number} ({$item->item_name} x{$item->quantity})"
                    );
                    $deductedAny = true;
                }
            }

            $locked->update(['stock_deducted_at' => now()]);
            return true;
        });
    }

    public function reverseForOrder(Order $order, string $reason = 'Order cancelled'): bool
    {
        return DB::transaction(function () use ($order, $reason) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if (!$locked || $locked->stock_deducted_at === null || $locked->stock_reversed_at !== null) {
                return false;
            }

            $movements = InventoryMovement::where('reference_type', Order::class)
                ->where('reference_id', $locked->id)
                ->where('type', 'sale_deduction')
                ->get();

            foreach ($movements as $m) {
                $key = sprintf('order:%d:movement:%d:reverse', $locked->id, $m->id);
                $this->adjustStock(
                    $m->branch_id,
                    $m->ingredient_id,
                    abs((float) $m->quantity),
                    'sale_reversal',
                    (float) $m->unit_cost,
                    Order::class,
                    $locked->id,
                    $key,
                    "Reversed for Order {$locked->order_number}: {$reason}"
                );
            }

            $locked->update(['stock_reversed_at' => now()]);
            // Restore packaged retail stock quantities for cancelled order items
            $locked->loadMissing('items.menuItem');
            foreach ($locked->items as $item) {
                if ($item->menuItem && $item->menuItem->track_retail_stock) {
                    $item->menuItem->increment('stock_quantity', (float) $item->quantity);
                }
            }
            return true;
        });
    }

    public function recalculateRecipeCost(Recipe $recipe): float
    {
        $recipe->loadMissing('ingredients.ingredient');
        $total = 0;
        foreach ($recipe->ingredients as $ri) {
            $baseQty = $this->convertUnit((float) $ri->quantity, $ri->unit_id, $ri->ingredient->base_unit_id);
            $wastageFactor = 1 + ((float) $ri->wastage_percent / 100);
            $cost = round($baseQty * $wastageFactor * (float) $ri->ingredient->unit_cost, 4);
            $ri->update(['computed_cost' => $cost]);
            $total += $cost;
        }
        $yield = max(0.01, (float) $recipe->yield_quantity);
        $perUnit = round($total / $yield, 4);
        $recipe->update(['total_cost' => $perUnit]);
        if (!$recipe->menu_variation_id) {
            $recipe->menuItem()->update(['cost_price' => round($perUnit, 2)]);
        }
        return $perUnit;
    }
}
