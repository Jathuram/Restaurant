<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComboItem extends Model
{
    protected $fillable = ['combo_menu_item_id', 'component_menu_item_id', 'quantity'];

    public function combo(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'combo_menu_item_id');
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'component_menu_item_id');
    }
}
