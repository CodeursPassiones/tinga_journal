<?php

namespace App\Http\Controllers;

use App\Support\Locale;
use Illuminate\Http\Request;

/**
 * Refonte J (#56) : sélecteur de langue. Mémorise le choix en session et, pour un utilisateur
 * connecté, dans `users.locale`. Retour uniquement vers un chemin relatif du site.
 */
class LocaleController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        abort_unless(Locale::supported($locale), 404);

        $request->session()->put(Locale::SESSION_KEY, $locale);

        $user = $request->user();
        if ($user && $user->locale !== $locale) {
            $user->forceFill(['locale' => $locale])->save();
        }

        return redirect()->to(Locale::safeReturn($request->input('retour'), '/'));
    }
}
