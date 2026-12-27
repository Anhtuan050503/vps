<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @mixin Model
 */
trait GeneratesCode
{
    protected static function bootGeneratesCode(): void
    {
        static::creating(function (Model $model): void {
            $column = $model->codeColumn();

            if (empty($model->{$column})) {
                // Mã tạm dài 24 ký tự, phù hợp cột VARCHAR(30)
                $model->{$column} = 'TMP-'.Str::upper(Str::random(20));
            }
        });

        static::created(function (Model $model): void {
            $column = $model->codeColumn();

            $code = $model->codePrefix()
                .str_pad(
                    (string) $model->getKey(),
                    6,
                    '0',
                    STR_PAD_LEFT
                );

            $model->updateQuietly([
                $column => $code,
            ]);
        });
    }

    protected function codeColumn(): string
    {
        return 'code';
    }

    abstract protected function codePrefix(): string;
}
