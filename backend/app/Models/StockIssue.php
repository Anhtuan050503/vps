<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockIssue extends Model
{
    protected $fillable = [
        'code',
        'branch_id',
        'created_by',
        'issue_date',
        'type',
        'status',
        'total_cost',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'datetime',
            'total_cost' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockIssueItem::class);
    }
}
