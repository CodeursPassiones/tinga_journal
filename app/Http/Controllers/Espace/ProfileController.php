<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Rules\Orcid;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Refonte E (#51) : « Mon compte » dans l'espace. Le courriel n'est pas modifiable ici. */
class ProfileController extends Controller
{
    public function show()
    {
        return view('v2.pages.espace.account.show', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['orcid' => Orcid::normalize($request->input('orcid')) ?: null]);

        $data = $request->validate([
            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],
            'institution' => ['nullable', 'string', 'max:190'],
            'orcid' => ['nullable', 'string', new Orcid, Rule::unique('users', 'orcid')->ignore($user->id)],
            'bio' => ['nullable', 'string', 'max:255'], // users.bio est un varchar(255)
            'locale' => ['required', Rule::in(['fr', 'en'])],
        ], [
            'firstname.required' => 'Indiquez votre prénom.',
            'lastname.required' => 'Indiquez votre nom.',
            'orcid.unique' => 'Cet identifiant ORCID est déjà associé à un autre compte.',
            'bio.max' => 'La notice biographique ne doit pas dépasser 255 caractères.',
            'locale.in' => 'Langue non prise en charge.',
        ]);

        $user->update($data);

        return redirect()->route('espace.account')->with('success', 'Votre profil est enregistré.');
    }

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(10)->letters()->numbers()],
        ], [
            'current_password.required' => 'Indiquez votre mot de passe actuel.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.required' => 'Choisissez un nouveau mot de passe.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'password.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.',
            'password.min' => 'Le mot de passe doit contenir au moins 10 caractères.',
            'password.letters' => 'Le mot de passe doit contenir au moins une lettre.',
            'password.numbers' => 'Le mot de passe doit contenir au moins un chiffre.',
        ]);

        $request->user()->update(['password' => $request->input('password')]);

        return redirect()->route('espace.account')->with('success', 'Votre mot de passe est modifié.');
    }
}
