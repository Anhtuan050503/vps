<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\GeneratesCode;
class Product extends Model
{
    use SoftDeletes, GeneratesCode;

    protected $fillable = [
        'sku',
        'name',
        'product_category_id',
        'unit',
        'image',
        'base_price',
        'list_price',
        'minimum_stock',
        'description',
        'is_active',
    ];
    public function branchStocks(): HasMany
{
    return $this->hasMany(BranchStock::class);
}
    protected function codeColumn(): string
{
    return 'sku';
}

protected function codePrefix(): string
{
    return 'SP';
}

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'list_price' => 'decimal:2',
            'minimum_stock' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            ProductCategory::class,
            'product_category_id'
        );
    }
    public function receiptItems(): HasMany
{
    return $this->hasMany(StockReceiptItem::class);
}

public function stockBatches(): HasMany
{
    return $this->hasMany(StockBatch::class);
}

}
