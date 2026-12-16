<?php

namespace App\Support;

use App\Models\ReviewAssignment;
use App\Models\Submission;

/**
 * Refonte H (#54) : rappels automatiques (commande `tinga:rappels`, planifiée chaque jour).
 *
 * - évaluations (invitation en attente ou rapport attendu) : J-7, J-1, puis « en retard » ;
 * - révisions attendues de l'auteur : J-7, J-1 ;
 * - résumé hebdomadaire à la rédaction des dossiers au-delà de l'objectif (`tinga.workflow.stage_days`).
 *
 * Idempotent : chaque rappel porte une clé (dossier/évaluation + échéance + palier) ; un rappel déjà créé pour la
 * même échéance n'est jamais renvoyé, même si le destinataire a désactivé le courriel (la notification en base
 * fait foi). Une nouvelle échéance fixée par la rédaction rouvre les rappels.
 * Double aveugle : les textes à l'évaluateur n'indiquent que matricule et titre.
 */
class Reminders
{
    /**
     * @return array<int, array{kind:string, to:string, text:string}> les rappels envoyés (ou qui le seraient en simulation)
     */
    public function run(bool $dry = false): array
    {
        $log = [];
        $today = now()->startOfDay();

        $this->reviews($today, $dry, $log);
        $this->revisions($today, $dry, $log);
        $this->overdue($today, $dry, $log);

        return $log;
    }

    private function reviews($today, bool $dry, array &$log): void
    {
        $assignments = ReviewAssignment::pending()->whereNotNull('due_at')
            ->whereHas('submission', fn ($q) => $q->where('stage', Submission::STAGE_IN_REVIEW))
            ->with('reviewer', 'submission')->get();

        foreach ($assignments as $a) {
            $left = (int) $today->diffInDays($a->due_at->copy()->startOfDay(), false);
            $reviewer = $a->reviewer;
            $s = $a->submission;
            $ref = $s->matricule.' (« '.$s->title.' »)';
            $due = $a->due_at->translatedFormat('j F Y');
            $url = EditorialMailer::reviewerUrl($a);
            $date = $a->due_at->format('Y-m-d');

            if ($left < 0) {
                $key = 'late:'.$a->id.':'.$date;
                $this->emit($log, $dry, $reviewer, 'rappels', 'review_late', $key, 'Évaluation en retard',
                    'L\'échéance du '.$due.' est dépassée pour l\'article '.$ref.'. Merci de rendre votre rapport dès que possible.', $url, 'évaluation en retard');
                foreach (Notifier::staff() as $staff) {
                    $this->emit($log, $dry, $staff, 'redaction', 'review_late_staff', 'late:'.$a->id.':'.$date, 'Évaluation en retard',
                        $reviewer->fullName().' n\'a pas rendu son rapport sur '.$ref.' (échéance du '.$due.').',
                        EditorialMailer::staffUrl($s), 'évaluation en retard (rédaction)');
                }
            } elseif ($left <= 7) {
                $tier = $left <= 1 ? 'd1' : 'd7';
                $this->emit($log, $dry, $reviewer, 'rappels', 'review_due_'.$tier, $tier.':'.$a->id.':'.$date,
                    $tier === 'd1' ? 'Évaluation à rendre demain' : 'Évaluation à rendre dans '.$left.' jours',
                    'L\'évaluation de l\'article '.$ref.' est attendue pour le '.$due.'.', $url, 'évaluation '.($tier === 'd1' ? 'J-1' : 'J-7'));
            }
        }
    }

    private function revisions($today, bool $dry, array &$log): void
    {
        $submissions = Submission::where('stage', Submission::STAGE_REVISIONS)->whereNotNull('revision_due_at')->with('author')->get();

        foreach ($submissions as $s) {
            $left = (int) $today->diffInDays($s->revision_due_at->copy()->startOfDay(), false);
            if ($left < 0 || $left > 7) {
                continue;
            }
            $tier = $left <= 1 ? 'd1' : 'd7';
            $this->emit($log, $dry, $s->author, 'rappels', 'revision_due_'.$tier, $tier.':'.$s->id.':'.$s->revision_due_at->format('Y-m-d'),
                $tier === 'd1' ? 'Version révisée attendue demain' : 'Version révisée attendue dans '.$left.' jours',
                'La version révisée de votre soumission '.$s->matricule.' (« '.$s->title.' ») est attendue pour le '.$s->revision_due_at->translatedFormat('j F Y').'.',
                EditorialMailer::authorUrl($s), 'révision '.($tier === 'd1' ? 'J-1' : 'J-7'));
        }
    }

    /** Un résumé par semaine ISO, seulement s'il y a des dossiers en retard. */
    private function overdue($today, bool $dry, array &$log): void
    {
        $late = Submission::late()->orderBy('stage_changed_at')->get();
        if ($late->isEmpty()) {
            return;
        }
        $days = (int) config('tinga.workflow.stage_days', 30);
        $lines = $late->take(10)->map(fn ($s) => $s->matricule.' : '.$s->daysInStage().' jours ('.$s->stageLabel().')')->implode(' ; ');
        $body = $late->count().' dossier'.($late->count() > 1 ? 's dépassent' : ' dépasse').' l\'objectif de '.$days.' jours par étape. '.$lines.($late->count() > 10 ? ' ; …' : '');

        foreach (Notifier::staff() as $staff) {
            $this->emit($log, $dry, $staff, 'rappels', 'overdue_summary', 'overdue:'.$today->format('o-\WW'),
                'Dossiers en retard', $body, route('admin.submissions.index', [], false), 'résumé des dossiers en retard');
        }
    }

    private function emit(array &$log, bool $dry, $user, string $category, string $event, string $key, string $title, string $body, string $url, string $kind): void
    {
        if (Notifier::alreadySent($user, $event, $key)) {
            return;
        }
        $log[] = ['kind' => $kind, 'to' => $user->email, 'text' => $title.' : '.$body];
        if (! $dry) {
            Notifier::send($user, $category, $event, $title, $body, $url, null, true, $key);
        }
    }
}
