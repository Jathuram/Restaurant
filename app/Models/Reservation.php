<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reservation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'branch_id', 'customer_id', 'restaurant_table_id', 'reservation_code',
        'customer_name', 'customer_phone', 'customer_email', 'guest_count',
        'reservation_date', 'start_time', 'end_time', 'deposit_amount',
        'deposit_paid', 'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'reservation_date' => 'date',
        'deposit_amount' => 'decimal:2',
        'deposit_paid' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'restaurant_table_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
