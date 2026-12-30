<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ingredient extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'base_unit_id', 'sku', 'name', 'description',
        'unit_cost', 'minimum_stock', 'reorder_quantity', 'track_expiry', 'is_active',
    ];

    protected $casts = [
        'unit_cost' => 'decimal:4',
        'minimum_stock' => 'decimal:4',
        'reorder_quantity' => 'decimal:4',
        'track_expiry' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(IngredientCategory::class, 'category_id');
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(MeasurementUnit::class, 'base_unit_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function stockForBranch(int $branchId): float
    {
        $stock = $this->stocks->firstWhere('branch_id', $branchId)
            ?? $this->stocks()->where('branch_id', $branchId)->first();
        return (float) ($stock?->quantity ?? 0);
    }
}
