<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceItem extends Model
{
    protected $fillable = [
    'invoice_id',
    'item_type',
    'product_id',
    'stock_batch_id',
    'description',
    'warranty_months',
    'quantity',
    'unit_price',
    'subtotal',
    'total_cost',
    'notes',
];


    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'warranty_months' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
    public function stockBatch(): BelongsTo
{
    return $this->belongsTo(
        StockBatch::class,
        'stock_batch_id'
    );
}

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(InvoiceItemAllocation::class);
    }
}
