<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\Orcid;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/** Refonte E (#51) : inscription publique d'un auteur et vérification de l'adresse e-mail. */
class RegisterWebController extends Controller
{
    public function show()
    {
        return view('v2.pages.web.register.show');
    }

    public function store(Request $request)
    {
        // Champ piège : un robot le remplit. Réponse identique, rien n'est créé.
        if (filled($request->input('website'))) {
            return $this->neutral();
        }

        $request->merge(['orcid' => Orcid::normalize($request->input('orcid')) ?: null]);

        $data = $request->validate([
            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'institution' => ['required', 'string', 'max:190'],
            // Pas de règle `unique` sur le courriel : elle révélerait les comptes existants.
            'orcid' => ['nullable', 'string', new Orcid, 'unique:users,orcid'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
            'firstname.required' => __('Indiquez votre prénom.'),
            'lastname.required' => __('Indiquez votre nom.'),
            'email.required' => __('Indiquez votre adresse électronique.'),
            'email.email' => __('Cette adresse électronique n\'est pas valide.'),
            'institution.required' => __('Indiquez votre institution.'),
            'orcid.unique' => __('Cet identifiant ORCID est déjà associé à un compte.'),
            'password.required' => __('Choisissez un mot de passe.'),
            'password.confirmed' => __('La confirmation du mot de passe ne correspond pas.'),
            'password.min' => __('Le mot de passe doit contenir au moins 10 caractères.'),
            'password.letters' => __('Le mot de passe doit contenir au moins une lettre.'),
            'password.numbers' => __('Le mot de passe doit contenir au moins un chiffre.'),
            'terms.accepted' => __('Vous devez accepter les conditions d\'utilisation pour créer un compte.'),
        ]);

        $email = mb_strtolower(trim($data['email']));

        // Courriel déjà utilisé : même réponse que pour une création réussie (pas d'énumération).
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            return $this->neutral();
        }

        $user = User::create([
            'firstname' => trim($data['firstname']),
            'lastname' => trim($data['lastname']),
            'email' => $email,
            'institution' => trim($data['institution']),
            'orcid' => $data['orcid'] ?? null,
            'password' => $data['password'],
            'status' => User::STATUS_PENDING,
            'accepted_terms_at' => now(),
            'locale' => \App\Support\Locale::current(),
        ]);
        $user->assignRole('author');

        $this->sendVerification($user);

        return $this->neutral();
    }

    public function done()
    {
        return view('v2.pages.web.register.done');
    }

    /** Lien signé reçu par courriel. */
    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::find($id);
        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }
        if ($user->status === User::STATUS_PENDING) {
            $user->forceFill(['status' => User::STATUS_ACTIVE])->save();
        }

        return redirect()->route('login')->with('success', __('Votre adresse électronique est confirmée. Vous pouvez maintenant vous connecter.'));
    }

    /** Renvoi du courriel de vérification (réponse neutre). */
    public function resend(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::whereRaw('lower(email) = ?', [mb_strtolower(trim($request->input('email')))])->first();
        if ($user && $user->status === User::STATUS_PENDING) {
            $this->sendVerification($user);
        }

        return $this->neutral();
    }

    private function sendVerification(User $user): void
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            // Le compte est créé : l'échec d'envoi est journalisé sans bloquer l'inscription.
            report($e);
        }
    }

    private function neutral()
    {
        return redirect()->route('v2.register.done');
    }
}
