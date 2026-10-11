<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasDisplayOrder
{
    public static function bootHasDisplayOrder(): void
    {
        static::creating(function (Model $model): void {
            if (! $model->getAttribute('sort_order')) {
                $model->setAttribute('sort_order', (int) $model->newQuery()->max('sort_order') + 1);
            }
        });
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
