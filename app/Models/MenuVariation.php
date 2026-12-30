<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuVariation extends Model
{
    protected $fillable = ['menu_item_id', 'name', 'price_adjustment', 'selling_price', 'is_default', 'is_active'];

    protected $casts = [
        'price_adjustment' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
