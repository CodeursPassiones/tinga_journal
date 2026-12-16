<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Refonte J (#56) : langue de l'interface (fr par défaut, en). Les chaînes françaises servent de
 * clés de traduction (lang/en.json) : en français, `__()` renvoie le texte tel quel.
 */
class Locale
{
    public const SUPPORTED = ['fr', 'en'];

    public const DEFAULT = 'fr';

    public const SESSION_KEY = 'tg_locale';

    /** Paramètre d'URL des balises hreflang (`lang` est déjà le filtre de langue des publications). */
    public const QUERY_PARAM = 'hl';

    public static function supported(?string $locale): bool
    {
        return is_string($locale) && in_array($locale, self::SUPPORTED, true);
    }

    /** Langue à appliquer : session, puis compte, puis défaut. */
    public static function resolve(Request $request): string
    {
        $session = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;
        if (self::supported($session)) {
            return $session;
        }

        $user = $request->user();
        if ($user && self::supported($user->locale)) {
            return $user->locale;
        }

        return self::DEFAULT;
    }

    public static function apply(string $locale): void
    {
        $locale = self::supported($locale) ? $locale : self::DEFAULT;
        app()->setLocale($locale);
        Carbon::setLocale($locale);
    }

    public static function current(): string
    {
        return self::supported(app()->getLocale()) ? app()->getLocale() : self::DEFAULT;
    }

    public static function isEnglish(): bool
    {
        return self::current() === 'en';
    }

    /** La langue vers laquelle bascule le sélecteur. */
    public static function other(): string
    {
        return self::isEnglish() ? 'fr' : 'en';
    }

    public static function forUser(?User $user): string
    {
        return $user && self::supported($user->locale) ? $user->locale : self::DEFAULT;
    }

    /** Exécute $callback dans la langue donnée, puis restaure la langue courante. */
    public static function with(?string $locale, Closure $callback): mixed
    {
        $previous = app()->getLocale();
        $previousCarbon = Carbon::getLocale();
        self::apply(self::supported($locale) ? $locale : self::DEFAULT);
        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
            Carbon::setLocale($previousCarbon);
        }
    }

    /**
     * Chemin relatif sûr (même site) : commence par une seule barre oblique, sans `\`, sans caractère
     * de contrôle, sans schéma. Sinon $default.
     */
    public static function safeReturn(?string $path, string $default = '/'): string
    {
        if (! is_string($path) || $path === '' || $path[0] !== '/') {
            return $default;
        }
        if (str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path)) {
            return $default;
        }
        return $path;
    }

    /** Valeur d'un champ selon la langue : [texte, repli_français_utilisé]. */
    public static function field(?string $fr, ?string $en): array
    {
        if (self::isEnglish() && filled($en)) {
            return [$en, false];
        }

        return [$fr, self::isEnglish() && filled($fr)];
    }
}
