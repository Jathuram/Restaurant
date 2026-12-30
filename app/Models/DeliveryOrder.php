<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryOrder extends Model
{
    protected $fillable = [
        'order_id', 'branch_id', 'delivery_zone_id', 'driver_id',
        'customer_name', 'customer_phone', 'delivery_address', 'landmark',
        'delivery_charge', 'cod_amount', 'cod_collected', 'cod_settled_at',
        'status', 'dispatched_at', 'delivered_at', 'notes',
    ];

    protected $casts = [
        'delivery_charge' => 'decimal:2',
        'cod_amount' => 'decimal:2',
        'cod_collected' => 'boolean',
        'cod_settled_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }
}
