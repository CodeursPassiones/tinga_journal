<?php

namespace App\Support;

use App\Mail\AccountInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/** Refonte E (#51) : émission d'une invitation (statut « Invité », lien signé de 7 jours). */
class AccountInvitations
{
    public const VALID_DAYS = 7;

    /** Rôles qu'une invitation peut attribuer. */
    public const ROLES = ['author', 'reviewer', 'manager'];

    /** Marque l'utilisateur comme invité et envoie le courriel. Retourne false si l'envoi a échoué (journalisé). */
    public static function send(User $user): bool
    {
        $user->forceFill(['status' => User::STATUS_INVITED, 'invited_at' => now()])->save();

        // `t` lie le lien à la dernière invitation : réinviter invalide les liens précédents.
        $url = URL::temporarySignedRoute(
            'v2.invitation.show',
            now()->addDays(self::VALID_DAYS),
            ['user' => $user->id, 't' => $user->invited_at->timestamp]
        );
        $role = $user->roles->pluck('name')->map(fn ($r) => User::ROLE_LABELS[$r] ?? $r)->implode(', ');

        try {
            Mail::to($user->email)->send(new AccountInvitation($user, $url, $role));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** L'invitation désignée par ces paramètres est-elle encore la dernière et en attente ? */
    public static function isCurrent(User $user, $t): bool
    {
        return $user->status === User::STATUS_INVITED
            && $user->invited_at !== null
            && (string) $user->invited_at->timestamp === (string) $t;
    }
}
