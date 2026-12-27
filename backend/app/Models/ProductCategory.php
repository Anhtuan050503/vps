<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\GeneratesCode;
class ProductCategory extends Model
{
    use SoftDeletes, GeneratesCode;

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];
    protected function codePrefix(): string
{
    return 'DM';
}

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
