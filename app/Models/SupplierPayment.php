<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayment extends Model
{
    protected $fillable = [
        'payment_number', 'supplier_id', 'purchase_order_id', 'branch_id',
        'amount', 'method', 'reference_number', 'paid_at', 'notes', 'paid_by',
    ];

    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'date'];

    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function payer(): BelongsTo { return $this->belongsTo(User::class, 'paid_by'); }
}
