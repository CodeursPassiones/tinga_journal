<?php

namespace App\Support;

class Design
{
    public const SESSION_KEY = 'tg_design_v2';

    /** La prévisualisation est-elle autorisée dans l'environnement courant ? */
    public static function previewAllowed(): bool
    {
        return ! app()->environment('production')
            && app()->environment(config('tinga.design_preview_environments', ['local', 'staging']));
    }

    /** Le nouveau design est-il actif pour la requête courante ? */
    public static function enabled(): bool
    {
        if (static::previewAllowed() && app()->bound('request') && request()->hasSession()) {
            $override = request()->session()->get(static::SESSION_KEY);
            if ($override !== null) {
                return (bool) $override;
            }
        }

        return (bool) config('tinga.design_v2', false);
    }

    /** Retourne le nom du layout : $base (ancien) ou 'v2.'.$base (nouveau). */
    public static function layout(string $base = 'base'): string
    {
        return static::enabled() ? 'v2.'.$base : $base;
    }

    /**
     * Nom de la vue à rendre : 'v2.'.$name si le design v2 est actif et que
     * cette vue existe, sinon $name (ancien design).
     */
    public static function view(string $name): string
    {
        if (static::enabled() && view()->exists('v2.'.$name)) {
            return 'v2.'.$name;
        }

        return $name;
    }
}
