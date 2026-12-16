<?php

namespace App\Http\Middleware;

use App\Support\Design;
use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;

/**
 * Refonte J (#56) : applique la langue de l'interface (session, puis compte, puis français).
 * `?hl=en|fr` est mémorisé en session (URL des balises hreflang). Sans effet tant que le
 * nouveau design n'est pas actif : l'ancien site reste strictement en français.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        if (! Design::enabled()) {
            return $next($request);
        }

        $requested = $request->query(Locale::QUERY_PARAM);
        if ($request->isMethodSafe() && Locale::supported(is_string($requested) ? $requested : null) && $request->hasSession()) {
            $request->session()->put(Locale::SESSION_KEY, $requested);
        }

        // L'administration (/admin) reste en français (hors périmètre de la version anglaise, voir docs).
        Locale::apply($request->is('admin', 'admin/*') ? Locale::DEFAULT : Locale::resolve($request));

        return $next($request);
    }
}
