<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'branch_id', 'order_number', 'order_type', 'order_source', 'status',
        'table_id', 'customer_id', 'waiter_id', 'cashier_id',
        'merged_parent_order_id', 'split_from_order_id', 'guest_count',
        'subtotal', 'item_discount_total', 'order_discount_amount',
        'order_discount_type', 'order_discount_value', 'tax_rate', 'tax_amount',
        'service_charge_rate', 'service_charge_amount', 'delivery_charge',
        'grand_total', 'paid_amount', 'balance_due', 'payment_status',
        'is_priority', 'bill_requested', 'notes', 'kitchen_notes',
        'cancel_reason', 'approved_by', 'stock_deducted_at', 'stock_reversed_at',
        'sent_to_kitchen_at', 'accepted_at', 'preparing_at', 'ready_at',
        'served_at', 'completed_at', 'cancelled_at', 'idempotency_key',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'item_discount_total' => 'decimal:2',
        'order_discount_amount' => 'decimal:2',
        'order_discount_value' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'service_charge_rate' => 'decimal:2',
        'service_charge_amount' => 'decimal:2',
        'delivery_charge' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'is_priority' => 'boolean',
        'bill_requested' => 'boolean',
        'stock_deducted_at' => 'datetime',
        'stock_reversed_at' => 'datetime',
        'sent_to_kitchen_at' => 'datetime',
        'accepted_at' => 'datetime',
        'preparing_at' => 'datetime',
        'ready_at' => 'datetime',
        'served_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function kitchenTickets(): HasMany
    {
        return $this->hasMany(KitchenTicket::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->latestOfMany();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function deliveryOrder(): HasOne
    {
        return $this->hasOne(DeliveryOrder::class);
    }

    public function splitChildren(): HasMany
    {
        return $this->hasMany(Order::class, 'split_from_order_id');
    }

    public function isFinalized(): bool
    {
        return in_array($this->status, ['completed', 'cancelled'], true);
    }
}
