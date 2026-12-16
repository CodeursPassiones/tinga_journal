<?php

namespace App\Support;

/** Messages d'erreur partagés de la règle de mot de passe (règle : voir AppServiceProvider, Password::defaults()). */
class PasswordRules
{
    /** @return array<string, string> */
    public static function messages(string $field = 'password'): array
    {
        return [
            $field.'.required' => __('Choisissez un mot de passe.'),
            $field.'.confirmed' => __('La confirmation du mot de passe ne correspond pas.'),
            $field.'.min' => __('Le mot de passe doit contenir au moins 10 caractères.'),
            $field.'.letters' => __('Le mot de passe doit contenir au moins une lettre.'),
            $field.'.numbers' => __('Le mot de passe doit contenir au moins un chiffre.'),
        ];
    }
}
