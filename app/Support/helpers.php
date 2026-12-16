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

if (! function_exists('tinga_setting')) {
    /**
     * Paramètre de la revue (table journal_settings, avec cache), sinon valeur par défaut
     * de config('tinga.settings_defaults'), sinon $default.
     * Usage : tinga_setting('journal.issn')
     */
    function tinga_setting(string $key, mixed $default = null): mixed
    {
        return \App\Support\Settings::get($key, $default);
    }
}

if (! function_exists('tinga_settings_forget')) {
    /** Vide le cache des paramètres de la revue. */
    function tinga_settings_forget(): void
    {
        \App\Support\Settings::forget();
    }
}

if (! function_exists('asset_v')) {
    /**
     * URL d'un fichier de public/ avec version par date de modification (?v=...),
     * pour que le cache long du navigateur ne serve pas une ancienne version.
     * Repli sans ?v si le fichier n'existe pas.
     * Usage : asset_v('assets/css/v2/tinga.css')
     */
    function asset_v(string $path): string
    {
        return \App\Support\Asset::v($path);
    }
}
