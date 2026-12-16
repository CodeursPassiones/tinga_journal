<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discipline;
use App\Models\Issue;
use App\Models\Submission;
use App\Models\SubmissionMessage;
use App\Models\User;
use App\Support\IssueLabel;
use Illuminate\Http\Request;

/** Refonte F (#52) puis G (#53) : circuit (liste par étape) et fiche complète d'une soumission. */
class SubmissionAdminController extends Controller
{
    public function index(Request $request)
    {
        $stage = $request->query('etape');
        $disciplineId = (int) $request->query('discipline') ?: null;
        $onlyLate = $request->boolean('retard');

        $base = Submission::sent()->when($disciplineId, fn ($q) => $q->where('discipline_id', $disciplineId));
        $counts = (clone $base)->selectRaw('stage, count(*) as n')->groupBy('stage')->pluck('n', 'stage');
        $lateCount = (clone $base)->late()->count();

        $submissions = (clone $base)->with('author', 'discipline')
            ->when(isset(Submission::STAGES[$stage]), fn ($q) => $q->where('stage', $stage))
            ->when($onlyLate, fn ($q) => $q->late())
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('v2.pages.admin.submissions.index', [
            'submissions' => $submissions,
            'stage' => $stage,
            'counts' => $counts,
            'total' => $counts->sum(),
            'lateCount' => $lateCount,
            'onlyLate' => $onlyLate,
            'disciplines' => Discipline::orderBy('name')->pluck('name', 'id'),
            'disciplineId' => $disciplineId,
        ]);
    }

    public function show(Submission $submission)
    {
        abort_if($submission->isDraft(), 404);
        $submission->load('author', 'discipline', 'call', 'article');
        $files = $submission->files()->orderBy('version')->orderBy('id')->get();
        $events = $submission->events()->orderByDesc("id")->with("user")->get();
        $assignments = $submission->assignments()->with('reviewer', 'review')->orderBy('id')->get();

        $authorMessages = $submission->messages()->authorThread()->with('user')->oldest()->get();
        $reviewerMessages = SubmissionMessage::where('submission_id', $submission->id)
            ->where('thread', SubmissionMessage::THREAD_REVIEWER)->with('user')->oldest()->get()->groupBy('assignment_id');

        // Les messages de l'autre partie sont marqués comme lus à l'ouverture de la fiche.
        SubmissionMessage::where('submission_id', $submission->id)->whereNull('read_at')
            ->where('user_id', '!=', auth()->id())
            ->where(fn ($q) => $q->where('thread', SubmissionMessage::THREAD_AUTHOR)->orWhereNotNull('assignment_id'))
            ->update(['read_at' => now()]);

        $round = $submission->currentRound();
        $assignedIds = $assignments->where('round', $round)->pluck('reviewer_id')->all();
        $candidates = User::role('reviewer')->where('status', User::STATUS_ACTIVE)
            ->whereNotIn('id', $assignedIds)->where('id', '!=', $submission->user_id)
            ->withCount(['reviewAssignments as load_count' => fn ($q) => $q->pending()])
            ->orderBy('lastname')->orderBy('firstname')->get();

        $issues = $submission->stage === Submission::STAGE_ACCEPTED && ! $submission->article_id
            ? Issue::with('volume')->orderByDesc('publication_date')->orderByDesc('id')->get()
                ->mapWithKeys(fn (Issue $i) => [$i->id => IssueLabel::short($i).' - '.($i->title ?: 'Sans titre').($i->status === Issue::STATUS_DRAFT ? ' (brouillon)' : '')])
            : collect();

        return view('v2.pages.admin.submissions.show', compact(
            'submission', 'files', 'events', 'assignments', 'authorMessages', 'reviewerMessages', 'candidates', 'issues'
        ) + ['round' => $round, 'canDecide' => auth()->user()->hasRole('admin')]);
    }
}
