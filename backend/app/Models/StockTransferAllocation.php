<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransferAllocation extends Model
{
    protected $fillable = [
        'stock_transfer_item_id',
        'source_stock_batch_id',
        'quantity',
        'unit_cost',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function transferItem(): BelongsTo
    {
        return $this->belongsTo(StockTransferItem::class);
    }

    public function sourceBatch(): BelongsTo
    {
        return $this->belongsTo(
            StockBatch::class,
            'source_stock_batch_id'
        );
    }
}
