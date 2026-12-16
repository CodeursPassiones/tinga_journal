<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/** Refonte E (#51) : vérification de l'adresse e-mail, en français, lien signé valable 48 h. */
class VerifyEmailAddress extends VerifyEmail
{
    protected function verificationUrl($notifiable)
    {
        return URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addHours(48),
            ['id' => $notifiable->getKey(), 'hash' => sha1($notifiable->getEmailForVerification())]
        );
    }

    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject(__('Confirmez votre adresse électronique - Tɩ́ɩ́ŋá'))
            ->greeting(__('Bonjour,'))
            ->line(__('Merci de votre inscription à la revue Tɩ́ɩ́ŋá. Confirmez votre adresse électronique pour activer votre compte.'))
            ->action(__('Confirmer mon adresse'), $url)
            ->line(__('Ce lien est valable 48 heures. Si vous n\'êtes pas à l\'origine de cette inscription, ignorez ce message.'))
            ->salutation(__('La rédaction de Tɩ́ɩ́ŋá'));
    }
}
