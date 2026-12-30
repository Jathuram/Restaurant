<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id', 'ingredient_id', 'unit_id',
        'quantity_ordered', 'quantity_received', 'unit_cost', 'total_cost',
    ];

    protected $casts = [
        'quantity_ordered' => 'decimal:4',
        'quantity_received' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:2',
    ];

    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
    public function unit(): BelongsTo { return $this->belongsTo(MeasurementUnit::class, 'unit_id'); }
}
