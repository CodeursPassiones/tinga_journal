<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Rendu du Markdown simple des contenus (actualités, appels) : le HTML brut saisi est
 * supprimé et les liens dangereux (javascript:, data:) sont refusés.
 */
class Markdown
{
    public static function render(?string $text): HtmlString
    {
        return new HtmlString(Str::markdown((string) $text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));
    }
}
