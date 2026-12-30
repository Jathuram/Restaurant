<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceivedNoteItem extends Model
{
    protected $fillable = [
        'goods_received_note_id', 'purchase_order_item_id', 'ingredient_id',
        'unit_id', 'quantity_received', 'unit_cost', 'batch_number', 'expiry_date', 'total_cost',
    ];

    protected $casts = [
        'quantity_received' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:2',
        'expiry_date' => 'date',
    ];

    public function grn(): BelongsTo { return $this->belongsTo(GoodsReceivedNote::class, 'goods_received_note_id'); }
    public function ingredient(): BelongsTo { return $this->belongsTo(Ingredient::class); }
    public function unit(): BelongsTo { return $this->belongsTo(MeasurementUnit::class, 'unit_id'); }
}
