<?php

namespace App\Support;

use App\Models\JournalSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Paramètres de la revue : valeur en base (`journal_settings`) sinon valeur par défaut de
 * config('tinga.settings_defaults') sinon le défaut passé à l'appel. Mis en cache.
 */
class Settings
{
    public const CACHE_KEY = 'tinga.journal_settings';

    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, function () {
            try {
                if (! Schema::hasTable('journal_settings')) {
                    return [];
                }

                return JournalSetting::query()->pluck('value', 'key')
                    ->map(fn ($raw) => JournalSetting::decode($raw))
                    ->all();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::all();
        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        // Les clés contiennent des points : pas de notation pointée de config().
        return (config('tinga.settings_defaults') ?? [])[$key] ?? $default;
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
