<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class StockBatch extends Model
{
    protected $fillable = [
        'stock_receipt_item_id',
        'stock_transfer_item_id',
        'branch_id',
        'product_id',
        'initial_quantity',
        'remaining_quantity',
        'unit_cost',
        'received_at',
        'stock_transfer_item_id',
    ];
    public function allocations(): HasMany
{
    return $this->hasMany(StockBatchAllocation::class);
}
    protected function casts(): array
    {
        return [
            'initial_quantity' => 'decimal:3',
            'remaining_quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }
    public function transferItem(): BelongsTo
{
    return $this->belongsTo(StockTransferItem::class);
}

    public function receiptItem(): BelongsTo
    {
        return $this->belongsTo(StockReceiptItem::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
