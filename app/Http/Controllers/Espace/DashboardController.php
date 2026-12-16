<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\SubmissionEvent;

/**
 * Tableau de bord minimal de l'espace (/espace). Les lots F (auteur) et G (rédaction,
 * évaluateur) l'enrichiront ; les tuiles ci-dessous sont des compteurs simples.
 */
class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $panels = [];
        $staff = null;

        if ($user->hasAnyRole(['admin', 'manager'])) {
            $panels['staff'] = [
                'title' => 'Rédaction',
                'tiles' => [
                    ['label' => 'Nouvelles soumissions', 'value' => Submission::atStage(Submission::STAGE_RECEIVED)->count()],
                    ['label' => 'En évaluation', 'value' => Submission::atStage(Submission::STAGE_IN_REVIEW)->count()],
                    ['label' => 'En retard', 'value' => Submission::late()->count()],
                    ['label' => 'Prêtes à publier', 'value' => Submission::atStage(Submission::STAGE_ACCEPTED)->count()],
                    ['label' => 'Évaluations en retard', 'value' => $this->lateAssignments()->count()],
                ],
            ];
            // Refonte G : compteurs par étape, retards (objectif de stage_days jours par étape), activité récente.
            $counts = Submission::sent()->selectRaw('stage, count(*) as n')->groupBy('stage')->pluck('n', 'stage');
            $staff = [
                'stages' => collect(Submission::STAGES)->map(fn ($label, $code) => ['code' => $code, 'label' => $label, 'count' => (int) ($counts[$code] ?? 0)]),
                'lateSubmissions' => Submission::late()->with('author:id,firstname,lastname')->orderBy('stage_changed_at')->limit(10)->get(),
                'lateReviews' => $this->lateAssignments()->with('reviewer:id,firstname,lastname', 'submission:id,matricule,title')->orderBy('due_at')->limit(10)->get(),
                'activity' => SubmissionEvent::with('submission:id,matricule,title', 'user:id,firstname,lastname')->latest('id')->limit(10)->get(),
                'days' => (int) config('tinga.workflow.stage_days', 30),
            ];
        }

        $reviewer = null;
        if ($user->hasRole('reviewer')) {
            $mineAssignments = ReviewAssignment::forReviewer($user)->pending()
                ->whereHas('submission', fn ($q) => $q->where('stage', Submission::STAGE_IN_REVIEW))
                ->with('submission:id,matricule,title,stage')->orderByRaw('due_at is null')->orderBy('due_at')->get();
            $reviewer = [
                'invitations' => $mineAssignments->filter->isAwaitingResponse(),
                'todo' => $mineAssignments->where('status', ReviewAssignment::STATUS_ACCEPTED),
            ];
            $panels['reviewer'] = [
                'title' => 'Évaluation',
                'tiles' => [
                    ['label' => 'Invitations en attente', 'value' => $reviewer['invitations']->count()],
                    ['label' => 'Évaluations à rendre', 'value' => $reviewer['todo']->count()],
                ],
            ];
        }

        $mine = null;
        if ($user->hasRole('author')) {
            $counts = Submission::ownedBy($user)->selectRaw('stage, count(*) as n')->groupBy('stage')->pluck('n', 'stage');
            $tiles = [['label' => 'Brouillons', 'value' => (int) ($counts[Submission::STAGE_DRAFT] ?? 0)]];
            foreach (Submission::STAGES as $stage => $label) {
                $tiles[] = ['label' => $label, 'value' => (int) ($counts[$stage] ?? 0)];
            }
            $panels['author'] = ['title' => 'Mes soumissions', 'tiles' => $tiles];
            $mine = Submission::ownedBy($user)->orderByDesc('updated_at')->orderByDesc('id')->limit(5)->get();
        }

        return view('v2.pages.espace.dashboard', compact('panels', 'mine', 'staff', 'reviewer'));
    }

    /** Évaluations dont l'échéance est dépassée (dossier encore en évaluation, rapport non rendu). */
    private function lateAssignments()
    {
        return ReviewAssignment::pending()->whereNotNull('due_at')->where('due_at', '<', now()->startOfDay()->toDateString())
            ->whereHas('submission', fn ($q) => $q->where('stage', Submission::STAGE_IN_REVIEW));
    }
}
