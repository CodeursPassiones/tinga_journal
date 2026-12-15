<?php

namespace App\Http\Middleware;

use App\Support\Design;
use Closure;
use Illuminate\Http\Request;

/**
 * Alias `design.v2` : 404 tant que le nouveau design n'est pas actif
 * (config('tinga.design_v2'), ou aperçu ?design=v2 en local / staging).
 */
class EnsureDesignV2
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(Design::enabled(), 404);

        return $next($request);
    }
}
