<?php

namespace App\Traits;

use Illuminate\Support\Str;

/**
 * Remplit `slug` à la création à partir de `title` (unique : suffixe -2, -3…).
 */
trait GeneratesSlug
{
    protected static function bootGeneratesSlug(): void
    {
        static::creating(function ($model) {
            if (! empty($model->slug)) {
                return;
            }
            $base = Str::slug((string) $model->title) ?: 'sans-titre';
            $slug = $base;
            $i = 2;
            while (static::where('slug', $slug)->exists()) {
                $slug = $base.'-'.$i++;
            }
            $model->slug = $slug;
        });
    }
}
