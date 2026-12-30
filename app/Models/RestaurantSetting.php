<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestaurantSetting extends Model
{
    protected $fillable = ['branch_id', 'key', 'value', 'group', 'type'];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
