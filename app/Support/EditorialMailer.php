<?php

namespace App\Support;

use App\Mail\ReviewerInvitation;
use App\Mail\SubmissionDecisionNotice;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;

/**
 * Point d'appel unique des notifications du circuit éditorial (refonte G #53, H #54).
 *
 * Tout le code du circuit appelle `EditorialMailer::notify(<événement>, $submission, $contexte)`. Chaque événement
 * compose les textes et choisit les destinataires, puis passe par `Notifier::send()` (notification en base, courriel
 * selon les préférences). Un échec est journalisé (`report()`), jamais bloquant.
 *
 * Double aveugle : un texte destiné à un évaluateur n'indique que le matricule et le titre (jamais d'auteur,
 * d'institution ou de co-auteur) ; un texte destiné à l'auteur ne nomme jamais un évaluateur.
 * Seule la rédaction voit les deux identités.
 *
 * Événements : submission_received, stage_changed, decision, reviewer_invited, reviewer_reminded, reviewer_responded,
 * review_submitted, revisions_submitted, message_posted.
 */
class EditorialMailer
{
    public const EVENTS = [
        'submission_received', 'reviewer_invited', 'reviewer_reminded', 'reviewer_responded', 'review_submitted',
        'decision', 'stage_changed', 'revisions_submitted', 'message_posted',
    ];

    /** @param  array<string,mixed>  $context */
    public static function notify(string $event, Submission $submission, array $context = []): void
    {
        try {
            match ($event) {
                'submission_received' => self::submissionReceived($submission),
                'stage_changed' => self::stageChanged($submission, (string) ($context['stage'] ?? $submission->stage)),
                'decision' => self::decision($submission, $context),
                'reviewer_invited' => self::reviewerInvitation($context['assignment'], false),
                'reviewer_reminded' => self::reviewerInvitation($context['assignment'], true),
                'reviewer_responded' => self::reviewerResponded($submission, $context['assignment'], (string) ($context['answer'] ?? '')),
                'review_submitted' => self::reviewSubmitted($submission, $context['assignment']),
                'revisions_submitted' => self::revisionsSubmitted($submission, (int) ($context['version'] ?? 0)),
                'message_posted' => self::messagePosted($submission, $context),
                default => null,
            };
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // --- Chemins des pages ---------------------------------------------------------------

    public static function authorUrl(Submission $s): string
    {
        return route('espace.submissions.show', $s, false);
    }

    public static function staffUrl(Submission $s): string
    {
        return route('admin.submissions.show', $s, false);
    }

    public static function reviewerUrl(ReviewAssignment $a): string
    {
        return route('espace.reviews.show', $a, false);
    }

    /** Référence « TINGA-2026-0001 (Titre) » : seul élément d'identification d'un dossier pour un évaluateur. */
    private static function ref(Submission $s): string
    {
        return $s->matricule.' (« '.$s->title.' »)';
    }

    /** Envoie la même notification à toute la rédaction (sauf, éventuellement, l'auteur de l'action). */
    private static function toStaff(string $event, string $title, string $body, string $url, bool $email = true, array $data = [], ?int $exceptUserId = null): void
    {
        foreach (Notifier::staff() as $staff) {
            if ($staff->id === $exceptUserId) {
                continue;
            }
            Notifier::send($staff, 'redaction', $event, $title, $body, $url, null, $email, null, $data);
        }
    }

    // --- Événements ----------------------------------------------------------------------

    private static function submissionReceived(Submission $s): void
    {
        $s->loadMissing('author');
        // Les courriels (accusé de réception à l'auteur, avis à l'adresse de la revue) sont envoyés par SubmissionSubmitter.
        Notifier::send($s->author, 'suivi', 'submission_received', 'Soumission reçue',
            'Votre soumission '.self::ref($s).' a bien été reçue par la rédaction.',
            self::authorUrl($s), null, false, null, ['submission_id' => $s->id]);

        self::toStaff('submission_received', 'Nouvelle soumission',
            'Nouvelle soumission '.self::ref($s).' de '.$s->author->fullName().'.',
            self::staffUrl($s), false, ['submission_id' => $s->id]);
    }

    private static function stageChanged(Submission $s, string $stage): void
    {
        $s->loadMissing('author');
        $title = match ($stage) {
            Submission::STAGE_IN_REVIEW => 'Votre article est en évaluation',
            Submission::STAGE_WITHDRAWN => 'Soumission retirée',
            default => null,
        };
        if ($title === null) {
            return;
        }
        $body = $stage === Submission::STAGE_IN_REVIEW
            ? 'Votre soumission '.self::ref($s).' est passée en évaluation par les pairs.'
            : 'Votre soumission '.self::ref($s).' a été retirée par la rédaction.';
        Notifier::send($s->author, 'suivi', 'stage_changed', $title, $body, self::authorUrl($s), null, true, null, ['submission_id' => $s->id, 'stage' => $stage]);
    }

    private static function decision(Submission $s, array $context): void
    {
        $s->loadMissing('author');
        $decision = (string) $context['decision'];
        $label = Submission::DECISIONS[$decision] ?? $decision;
        $title = $decision === Submission::DECISION_REVISIONS ? 'Révisions demandées' : 'Décision sur votre soumission : '.mb_strtolower($label);
        $body = 'La rédaction a pris une décision sur votre soumission '.self::ref($s).' : '.mb_strtolower($label).'.';

        Notifier::send($s->author, 'decisions', 'decision', $title, $body, self::authorUrl($s),
            new SubmissionDecisionNotice($s, $decision, (string) ($context['message'] ?? '')),
            true, null, ['submission_id' => $s->id, 'decision' => $decision]);
    }

    private static function reviewerInvitation(ReviewAssignment $assignment, bool $reminder): void
    {
        $assignment->loadMissing('reviewer', 'submission');
        $s = $assignment->submission;
        $due = $assignment->due_at ? ' Échéance : '.$assignment->due_at->translatedFormat('j F Y').'.' : '';
        $title = $reminder ? 'Rappel : invitation à évaluer un article' : 'Invitation à évaluer un article';
        $body = ($reminder ? 'Rappel de la rédaction : l\'' : 'L\'').'article '.self::ref($s).' attend votre évaluation en double aveugle.'.$due;

        // Un évaluateur au compte pas encore activé reçoit déjà le courriel d'activation : notification seule.
        $active = $assignment->reviewer->status === User::STATUS_ACTIVE;
        Notifier::send($assignment->reviewer, 'invitations', $reminder ? 'reviewer_reminded' : 'reviewer_invited', $title, $body,
            self::reviewerUrl($assignment), $active ? new ReviewerInvitation($assignment, $reminder) : null, $active,
            null, ['submission_id' => $s->id, 'assignment_id' => $assignment->id]);
    }

    private static function reviewerResponded(Submission $s, ReviewAssignment $assignment, string $answer): void
    {
        $assignment->loadMissing('reviewer');
        $name = $assignment->reviewer->fullName();
        $accepted = $answer === 'accept';
        self::toStaff('reviewer_responded',
            $accepted ? 'Invitation acceptée' : 'Invitation déclinée',
            $name.($accepted ? ' a accepté' : ' a décliné').' l\'invitation à évaluer '.self::ref($s).'.',
            self::staffUrl($s), true, ['submission_id' => $s->id, 'assignment_id' => $assignment->id, 'answer' => $answer]);
    }

    private static function reviewSubmitted(Submission $s, ReviewAssignment $assignment): void
    {
        $assignment->loadMissing('reviewer');
        self::toStaff('review_submitted', 'Évaluation rendue',
            $assignment->reviewer->fullName().' a rendu son rapport sur '.self::ref($s).'.',
            self::staffUrl($s), true, ['submission_id' => $s->id, 'assignment_id' => $assignment->id]);
    }

    private static function revisionsSubmitted(Submission $s, int $version): void
    {
        $s->loadMissing('author');
        self::toStaff('revisions_submitted', 'Version révisée déposée',
            $s->author->fullName().' a déposé la version révisée n° '.$version.' de '.self::ref($s).'.',
            self::staffUrl($s), true, ['submission_id' => $s->id, 'version' => $version]);
    }

    private static function messagePosted(Submission $s, array $context): void
    {
        $thread = $context['thread'] ?? 'author';
        $from = $context['from'] ?? 'staff';
        $data = ['submission_id' => $s->id, 'thread' => $thread];

        if ($from === 'staff') {
            if ($thread === 'reviewer') {
                $assignment = $context['assignment'];
                $assignment->loadMissing('reviewer');
                Notifier::send($assignment->reviewer, 'messages', 'message_posted', 'Nouveau message de la rédaction',
                    'La rédaction vous a écrit à propos de l\'article '.self::ref($s).'.',
                    self::reviewerUrl($assignment).'#messages', null, true, null, $data + ['assignment_id' => $assignment->id]);
            } else {
                $s->loadMissing('author');
                Notifier::send($s->author, 'messages', 'message_posted', 'Nouveau message de la rédaction',
                    'La rédaction vous a écrit à propos de votre soumission '.self::ref($s).'.',
                    self::authorUrl($s).'#messages', null, true, null, $data);
            }

            return;
        }

        // Auteur ou évaluateur -> rédaction (qui voit les deux identités).
        if ($from === 'reviewer') {
            $assignment = $context['assignment'];
            $assignment->loadMissing('reviewer');
            $who = 'L\'évaluateur '.$assignment->reviewer->fullName();
            $data['assignment_id'] = $assignment->id;
        } else {
            $s->loadMissing('author');
            $who = 'L\'auteur '.$s->author->fullName();
        }
        self::toStaff('message_posted', 'Nouveau message', $who.' a écrit à propos de '.self::ref($s).'.',
            self::staffUrl($s).($from === 'reviewer' ? '#evaluation-'.$assignment->id : '#messages-auteur'), true, $data, auth()->id());
    }
}
