<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RestaurantTable extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'branch_id', 'dining_area_id', 'table_number', 'name', 'capacity',
        'status', 'qr_token', 'position_x', 'position_y', 'shape',
        'merged_into_table_id', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (RestaurantTable $table) {
            if (empty($table->qr_token)) {
                $table->qr_token = Str::random(32);
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function diningArea(): BelongsTo
    {
        return $this->belongsTo(DiningArea::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'table_id');
    }

    public function activeOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'table_id')
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready', 'served'])
            ->latestOfMany();
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'restaurant_table_id');
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'merged_into_table_id');
    }

    public function mergedChildren(): HasMany
    {
        return $this->hasMany(RestaurantTable::class, 'merged_into_table_id');
    }

    public function occupancyMinutes(): ?int
    {
        $order = $this->activeOrder;
        if (!$order) {
            return null;
        }
        return (int) $order->created_at->diffInMinutes(now());
    }

    public function refreshStatusFromOperations(): void
    {
        $hasActiveOrder = $this->orders()
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready', 'served'])
            ->exists();

        if ($hasActiveOrder) {
            $this->update(['status' => 'occupied']);
            return;
        }

        if ($this->status === 'occupied') {
            $this->update(['status' => 'cleaning']);
            return;
        }

        $hasUpcomingReservation = $this->reservations()
            ->whereDate('reservation_date', today())
            ->whereIn('status', ['confirmed', 'pending'])
            ->where('start_time', '<=', now()->addMinutes(45)->format('H:i:s'))
            ->where('end_time', '>=', now()->format('H:i:s'))
            ->exists();

        if ($hasUpcomingReservation && $this->status === 'available') {
            $this->update(['status' => 'reserved']);
        }
    }
}
