<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recipe extends Model
{
    protected $fillable = [
        'menu_item_id', 'menu_variation_id', 'name', 'yield_quantity',
        'instructions', 'total_cost', 'is_active',
    ];

    protected $casts = [
        'yield_quantity' => 'decimal:2',
        'total_cost' => 'decimal:4',
        'is_active' => 'boolean',
    ];

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(MenuVariation::class, 'menu_variation_id');
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }
}
