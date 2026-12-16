<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** Recette (#76) : réinitialisation du mot de passe en français (traduit selon la langue du destinataire). */
class ResetPasswordNotification extends ResetPassword
{
    protected function buildMailMessage($url)
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(__('Réinitialisation de votre mot de passe - Tɩ́ɩ́ŋá'))
            ->greeting(__('Bonjour,'))
            ->line(__('Vous recevez ce message car une demande de réinitialisation du mot de passe a été faite pour votre compte.'))
            ->action(__('Réinitialiser mon mot de passe'), $url)
            ->line(__('Ce lien de réinitialisation expirera dans :count minutes.', ['count' => $minutes]))
            ->line(__('Si vous n\'êtes pas à l\'origine de cette demande, aucune action n\'est requise.'))
            ->salutation(__('La rédaction de Tɩ́ɩ́ŋá'));
    }
}
