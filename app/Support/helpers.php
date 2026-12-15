<?php

use App\Support\Design;

if (! function_exists('tg_layout')) {
    /**
     * Nom du layout à étendre selon le flag DESIGN_V2.
     * Usage : @extends(tg_layout('base'))
     */
    function tg_layout(string $base = 'base'): string
    {
        return Design::layout($base);
    }
}

if (! function_exists('tg_view')) {
    /**
     * Nom de vue selon le flag DESIGN_V2, avec repli sur l'ancienne vue
     * tant que la vue v2 n'existe pas.
     * Usage : view(tg_view('pages.auth.login.index'))
     */
    function tg_view(string $name): string
    {
        return Design::view($name);
    }
}
