<?php

namespace App\Http\Middleware;

use App\Support\Design;
use Closure;
use Illuminate\Http\Request;

/**
 * ?design=v2 / ?design=v1 (mémorisé en session), local et staging uniquement.
 * Sans effet en production.
 */
class DesignPreview
{
    public function handle(Request $request, Closure $next)
    {
        if (Design::previewAllowed() && $request->hasSession()) {
            $choice = $request->query('design');
            if ($choice === 'v2') {
                $request->session()->put(Design::SESSION_KEY, true);
            } elseif ($choice === 'v1') {
                $request->session()->put(Design::SESSION_KEY, false);
            }
        }

        return $next($request);
    }
}
