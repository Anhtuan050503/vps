<?php

namespace App\Models;
use App\Models\Concerns\GeneratesCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use SoftDeletes, GeneratesCode;

    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'address',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
    protected function codePrefix(): string
{
    return 'CN';
}
    public function stocks(): HasMany
    {
        return $this->hasMany(BranchStock::class);
    }

    public function stockReceipts(): HasMany
    {
        return $this->hasMany(StockReceipt::class);
    }
    public function stockIssues(): HasMany
{
    return $this->hasMany(StockIssue::class);
}
    public function expenses(): HasMany
{
    return $this->hasMany(Expense::class);
}

}
