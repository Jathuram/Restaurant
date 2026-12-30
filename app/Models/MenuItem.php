<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'sku', 'name', 'slug', 'description', 'image',
        'base_price', 'cost_price', 'tax_rate', 'is_tax_inclusive',
        'kitchen_station', 'prep_time_minutes', 'calories', 'is_veg',
        'is_spicy', 'is_combo', 'is_featured', 'is_available',
        'is_online_visible', 'track_retail_stock', 'stock_quantity',
        'low_stock_threshold', 'stock_unit', 'is_packaged_good',
        'offer_price', 'offer_starts_at', 'offer_ends_at',
        'sort_order', 'is_active',
    ];

    protected $casts = [
        'base_price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'offer_price' => 'decimal:2',
        'is_tax_inclusive' => 'boolean',
        'is_veg' => 'boolean',
        'is_spicy' => 'boolean',
        'is_combo' => 'boolean',
        'is_featured' => 'boolean',
        'is_available' => 'boolean',
        'is_online_visible' => 'boolean',
        'track_retail_stock' => 'boolean',
        'is_packaged_good' => 'boolean',
        'stock_quantity' => 'decimal:2',
        'low_stock_threshold' => 'decimal:2',
        'is_active' => 'boolean',
        'offer_starts_at' => 'datetime',
        'offer_ends_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'category_id');
    }

    public function variations(): HasMany
    {
        return $this->hasMany(MenuVariation::class);
    }

    public function modifiers(): BelongsToMany
    {
        return $this->belongsToMany(MenuModifier::class, 'menu_item_modifiers')
            ->withPivot(['is_required', 'max_selections']);
    }

    public function branchSettings(): HasMany
    {
        return $this->hasMany(BranchMenuItem::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function primaryRecipe(): HasOne
    {
        return $this->hasOne(Recipe::class)->whereNull('menu_variation_id');
    }

    public function comboComponents(): HasMany
    {
        return $this->hasMany(ComboItem::class, 'combo_menu_item_id');
    }

    public function effectivePrice(?int $branchId = null): float
    {
        $now = now();
        if ($this->offer_price !== null
            && (!$this->offer_starts_at || $this->offer_starts_at->lte($now))
            && (!$this->offer_ends_at || $this->offer_ends_at->gte($now))) {
            return (float) $this->offer_price;
        }
        if ($branchId) {
            $override = $this->branchSettings->firstWhere('branch_id', $branchId)
                ?? $this->branchSettings()->where('branch_id', $branchId)->first();
            if ($override && $override->custom_price !== null) {
                return (float) $override->custom_price;
            }
        }
        return (float) $this->base_price;
    }

    public function isAvailableForBranch(?int $branchId = null): bool
    {
        if (!$this->is_active || !$this->is_available) {
            return false;
        }
        if ($branchId) {
            $override = $this->branchSettings->firstWhere('branch_id', $branchId)
                ?? $this->branchSettings()->where('branch_id', $branchId)->first();
            if ($override) {
                return (bool) $override->is_available;
            }
        }
        return true;
    }
}
