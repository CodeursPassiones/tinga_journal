<?php

namespace App\Support;

use App\Mail\ReviewerInvitation;
use App\Mail\SubmissionDecisionNotice;
use App\Models\ReviewAssignment;
use App\Models\Submission;

/**
 * Point d'appel unique des notifications du circuit éditorial (refonte G, #53).
 *
 * Tout le code du circuit appelle `EditorialMailer::notify(<événement>, ...)`. Seuls les
 * envois indispensables sont branchés ici (invitation / relance d'évaluateur, décision à
 * l'auteur) ; les autres événements sont des points d'extension pour le lot H (centre de
 * notifications, préférences, rappels) : il suffit d'ajouter un cas au `match`.
 * Un échec d'envoi est journalisé (`report()`), jamais bloquant.
 *
 * Événements : reviewer_invited, reviewer_reminded, reviewer_responded, review_submitted,
 * decision, stage_changed, revisions_submitted, message_posted.
 */
class EditorialMailer
{
    public const EVENTS = [
        'reviewer_invited', 'reviewer_reminded', 'reviewer_responded', 'review_submitted',
        'decision', 'stage_changed', 'revisions_submitted', 'message_posted',
    ];

    /** @param  array<string,mixed>  $context */
    public static function notify(string $event, Submission $submission, array $context = []): void
    {
        try {
            match ($event) {
                'reviewer_invited' => self::reviewerInvitation($context['assignment'], false),
                'reviewer_reminded' => self::reviewerInvitation($context['assignment'], true),
                'decision' => self::decision($submission, $context),
                default => null, // lot H
            };
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private static function reviewerInvitation(ReviewAssignment $assignment, bool $reminder): void
    {
        $assignment->loadMissing('reviewer', 'submission');
        $reviewer = $assignment->reviewer;
        // Un évaluateur encore « invité » (compte non activé) reçoit déjà le courriel d'activation du compte.
        if ($reviewer->status !== \App\Models\User::STATUS_ACTIVE) {
            return;
        }
        \Illuminate\Support\Facades\Mail::to($reviewer->email)->send(new ReviewerInvitation($assignment, $reminder));
    }

    private static function decision(Submission $submission, array $context): void
    {
        $submission->loadMissing('author');
        \Illuminate\Support\Facades\Mail::to($submission->author->email)->send(
            new SubmissionDecisionNotice($submission, (string) $context['decision'], (string) ($context['message'] ?? ''))
        );
    }
}
