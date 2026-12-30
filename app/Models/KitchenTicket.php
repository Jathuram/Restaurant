<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenTicket extends Model
{
    protected $fillable = [
        'order_id', 'branch_id', 'ticket_number', 'kitchen_station',
        'table_label', 'order_type', 'status', 'is_priority', 'notes',
        'accepted_at', 'started_at', 'ready_at', 'completed_at',
    ];

    protected $casts = [
        'is_priority' => 'boolean',
        'accepted_at' => 'datetime',
        'started_at' => 'datetime',
        'ready_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitchenTicketItem::class);
    }

    public function elapsedMinutes(): int
    {
        return (int) $this->created_at->diffInMinutes($this->ready_at ?? now());
    }
}
