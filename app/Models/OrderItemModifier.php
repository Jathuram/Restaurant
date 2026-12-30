<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemModifier extends Model
{
    protected $fillable = ['order_item_id', 'menu_modifier_id', 'modifier_name', 'price', 'quantity'];

    protected $casts = ['price' => 'decimal:2'];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function modifier(): BelongsTo
    {
        return $this->belongsTo(MenuModifier::class, 'menu_modifier_id');
    }
}
