<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountInvitations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Refonte E (#51) : l'invité choisit son mot de passe et accepte les CGU (lien signé, 7 jours). */
class InvitationWebController extends Controller
{
    public function show(Request $request, User $user)
    {
        if (! AccountInvitations::isCurrent($user, $request->query('t'))) {
            return response()->view('v2.pages.web.register.invitation-invalid', [], 410);
        }

        return view('v2.pages.web.register.invitation', ['invitee' => $user]);
    }

    public function accept(Request $request, User $user)
    {
        if (! AccountInvitations::isCurrent($user, $request->query('t'))) {
            return response()->view('v2.pages.web.register.invitation-invalid', [], 410);
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
            'password.required' => __('Choisissez un mot de passe.'),
            'password.confirmed' => __('La confirmation du mot de passe ne correspond pas.'),
            'password.min' => __('Le mot de passe doit contenir au moins 10 caractères.'),
            'password.letters' => __('Le mot de passe doit contenir au moins une lettre.'),
            'password.numbers' => __('Le mot de passe doit contenir au moins un chiffre.'),
            'terms.accepted' => __('Vous devez accepter les conditions d\'utilisation pour activer votre compte.'),
        ]);

        $user->forceFill([
            'password' => $data['password'],
            'status' => User::STATUS_ACTIVE,
            'accepted_terms_at' => now(),
            'email_verified_at' => $user->email_verified_at ?? now(), // l'invité a reçu le lien sur son adresse
        ])->save();

        return redirect()->route('login')->with('success', __('Votre compte est activé. Vous pouvez maintenant vous connecter.'));
    }
}
