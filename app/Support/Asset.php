<?php

namespace App\Support;

class Asset
{
    public static function v(string $path): string
    {
        $path = ltrim($path, '/');
        $file = public_path($path);
        $mtime = is_file($file) ? @filemtime($file) : false;

        return asset($path).($mtime ? '?v='.$mtime : '');
    }
}
