<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Models\ReviewAssignment;
use App\Models\Submission;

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

        if ($user->hasAnyRole(['admin', 'manager'])) {
            $panels['staff'] = [
                'title' => 'Rédaction',
                'tiles' => [
                    ['label' => 'Nouvelles soumissions', 'value' => Submission::atStage(Submission::STAGE_RECEIVED)->count()],
                    ['label' => 'En évaluation', 'value' => Submission::atStage(Submission::STAGE_IN_REVIEW)->count()],
                    ['label' => 'En retard', 'value' => Submission::late()->count()],
                    ['label' => 'Prêtes à publier', 'value' => Submission::atStage(Submission::STAGE_ACCEPTED)->count()],
                ],
            ];
        }

        if ($user->hasRole('reviewer')) {
            $panels['reviewer'] = [
                'title' => 'Évaluation',
                'tiles' => [
                    ['label' => 'Dossiers à évaluer', 'value' => ReviewAssignment::forReviewer($user)->pending()->count()],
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

        return view('v2.pages.espace.dashboard', compact('panels', 'mine'));
    }
}
