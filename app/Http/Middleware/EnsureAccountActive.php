<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Refonte E (#51) : un compte suspendu perd sa session en cours. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Votre compte est suspendu.'], 403);
            }

            return redirect()->route('login')->with('error', 'Votre compte est suspendu. Contactez la rédaction.');
        }

        return $next($request);
    }
}
