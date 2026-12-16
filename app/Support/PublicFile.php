<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** URL publique d'un fichier du disque `public` (couvertures, PDF de numéro). */
class PublicFile
{
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        if (str_starts_with($path, '/') || str_starts_with($path, 'storage/')) {
            return asset(ltrim($path, '/'));
        }

        return Storage::disk('public')->url($path);
    }

    /** 19 300 000 => « 18,4 Mo ». */
    public static function humanSize(?int $bytes): ?string
    {
        if (! $bytes) {
            return null;
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', ' ').' Mo';
        }

        return number_format(max($bytes / 1024, 1), 0, ',', ' ').' Ko';
    }
}
