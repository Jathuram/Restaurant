<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseReturnItem extends Model
{
    protected $fillable = ['purchase_return_id', 'ingredient_id', 'unit_id', 'quantity', 'unit_cost', 'total_cost'];
    protected $casts = ['quantity' => 'decimal:4', 'unit_cost' => 'decimal:4', 'total_cost' => 'decimal:2'];

    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
    public function unit(): BelongsTo { return $this->belongsTo(MeasurementUnit::class, 'unit_id'); }
}
