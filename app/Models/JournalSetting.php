<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JournalSetting extends Model
{
    use HasFactory;

    protected $table = 'journal_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => tinga_settings_forget());
        static::deleted(fn () => tinga_settings_forget());
    }

    /** Valeur décodée (JSON si possible, sinon texte brut). */
    public static function decode(?string $raw): mixed
    {
        if ($raw === null) {
            return null;
        }
        $decoded = json_decode($raw, true);

        return json_last_error() === JSON_ERROR_NONE && (is_array($decoded)) ? $decoded : $raw;
    }

    /** Enregistre une valeur (tableau encodé en JSON) et vide le cache. */
    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value]);
    }
}
