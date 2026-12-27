<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'code', 'branch_id', 'customer_id', 'vehicle_id',
        'created_by', 'invoice_date', 'subtotal',
        'discount_amount', 'total_amount', 'paid_amount',
        'total_cost', 'payment_status', 'status', 'notes','stock_batch_id',
    ];
public function stockBatch(): BelongsTo
{
    return $this->belongsTo(
        StockBatch::class,
        'stock_batch_id'
    );
}
    protected function casts(): array
    {
        return [
            'invoice_date' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }
public function payments(): HasMany
{
    return $this->hasMany(InvoicePayment::class);
}

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
    
}
