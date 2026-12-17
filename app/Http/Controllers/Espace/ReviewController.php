<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionMessage;
use App\Support\EditorialMailer;
use App\Support\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Refonte G (#53) : espace évaluateur. DOUBLE AVEUGLE : cet écran ne lit jamais l'auteur, ses
 * co-auteurs, ses courriels, son institution, la page de titre ni les fichiers complémentaires ;
 * le seul fichier servi est le manuscrit anonymisé, sous un nom neutre.
 */
class ReviewController extends Controller
{
    public const MANUSCRIPT_TYPES = [SubmissionFile::TYPE_MANUSCRIPT, SubmissionFile::TYPE_REVISION];

    public function index()
    {
        $assignments = ReviewAssignment::forReviewer(auth()->user())
            ->with('submission:id,matricule,title,stage', 'review')
            ->orderByRaw('due_at is null')->orderBy('due_at')->orderByDesc('id')->get();

        return view('v2.pages.espace.reviews.index', [
            'invitations' => $assignments->filter->isAwaitingResponse(),
            'todo' => $assignments->where('status', ReviewAssignment::STATUS_ACCEPTED),
            'done' => $assignments->where('status', ReviewAssignment::STATUS_DONE),
            'declined' => $assignments->where('status', ReviewAssignment::STATUS_DECLINED),
        ]);
    }

    public function show(ReviewAssignment $assignment)
    {
        $this->authorizeReviewer($assignment);
        $submission = $assignment->submission()->with('discipline')->first();
        $assignment->setRelation('submission', $submission);
        $review = $assignment->review;

        $messages = SubmissionMessage::reviewerThread($assignment)->oldest()->get();
        SubmissionMessage::reviewerThread($assignment)->whereNull('read_at')->where('user_id', '!=', auth()->id())->update(['read_at' => now()]);

        return view('v2.pages.espace.reviews.show', [
            'assignment' => $assignment,
            'submission' => $submission,
            'review' => $review,
            // Seulement les versions anonymisées du manuscrit (jamais page de titre, lettre, complémentaires).
            'manuscripts' => $assignment->canViewManuscript()
                ? $submission->files()->whereIn('type', self::MANUSCRIPT_TYPES)->orderByDesc('version')->orderByDesc('id')->get()
                : collect(),
            'messages' => $messages,
        ]);
    }

    public function respond(Request $request, ReviewAssignment $assignment): RedirectResponse
    {
        $this->authorizeReviewer($assignment);
        if ($assignment->submission->stage === Submission::STAGE_WITHDRAWN) {
            return $this->back($assignment)->withErrors(['answer' => __('Ce dossier a été retiré : vous n\'avez plus à l\'évaluer.')]);
        }
        $data = $request->validate([
            'answer' => ['required', Rule::in(['accept', 'decline'])],
            'reason' => ['nullable', 'required_if:answer,decline', 'string', 'max:2000'],
        ], [
            'answer.required' => __('Choisissez d\'accepter ou de décliner l\'invitation.'),
            'reason.required_if' => __('Indiquez le motif de votre refus.'),
        ]);
        if (! $assignment->isAwaitingResponse() || ! $assignment->submissionOpen()) {
            return $this->back($assignment)->withErrors(['answer' => __('Cette invitation n\'attend plus de réponse.')]);
        }

        $accept = $data['answer'] === 'accept';
        $assignment->forceFill(['status' => $accept ? ReviewAssignment::STATUS_ACCEPTED : ReviewAssignment::STATUS_DECLINED])->save();
        SubmissionWorkflow::log($assignment->submission, 'reviewer_responded',
            $assignment->reviewer->fullName().($accept ? ' a accepté l\'invitation à évaluer.' : ' a décliné l\'invitation à évaluer.'),
            auth()->user(), ['assignment_id' => $assignment->id, 'answer' => $data['answer'], 'reason' => $accept ? null : $data['reason']]);
        EditorialMailer::notify('reviewer_responded', $assignment->submission, ['assignment' => $assignment, 'answer' => $data['answer']]);

        return $this->back($assignment)->with('success', $accept ? __('Invitation acceptée : le manuscrit anonymisé est disponible.') : __('Invitation déclinée. Merci de votre réponse.'));
    }

    /** Brouillon (action=draft) ou envoi définitif (action=submit) du rapport. */
    public function save(Request $request, ReviewAssignment $assignment): RedirectResponse
    {
        $this->authorizeReviewer($assignment);
        if ($assignment->submission->stage === Submission::STAGE_WITHDRAWN) {
            return $this->back($assignment)->withErrors(['review' => __('Ce dossier a été retiré : vous n\'avez plus à l\'évaluer.')]);
        }
        if (! $assignment->canReview() || $assignment->review?->submitted_at) {
            return $this->back($assignment)->withErrors(['review' => __('Ce rapport ne peut plus être modifié.')]);
        }

        $submit = $request->input('action') === 'submit';
        $req = $submit ? 'required' : 'nullable';
        $rules = [
            'verdict' => [$req, Rule::in(array_keys(Review::VERDICTS))],
            'comment_author' => [$req, 'string', 'max:10000'],
            'comment_confidential' => ['nullable', 'string', 'max:10000'],
            'grid' => [$req, 'array'],
        ];
        foreach (array_keys(Review::CRITERIA) as $key) {
            $rules['grid.'.$key] = [$req, 'integer', 'between:1,5'];
        }
        $messages = [
            'verdict.required' => __('Choisissez une recommandation.'),
            'verdict.in' => __('Recommandation non valide.'),
            'comment_author.required' => __('Rédigez vos commentaires pour l\'auteur.'),
            'grid.required' => __('Notez chaque critère de 1 à 5.'),
            'grid.*.required' => __('Notez chaque critère de 1 à 5.'),
            'grid.*.between' => __('Chaque critère est noté de 1 à 5.'),
            'grid.*.integer' => __('Chaque critère est noté de 1 à 5.'),
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            // Un seul message pour toute la grille (et non un par critère, répété).
            $errors = $validator->errors();
            $bag = new MessageBag();
            foreach ($errors->messages() as $field => $msgs) {
                $key = str_starts_with($field, 'grid.') ? 'grid' : $field;
                foreach ($msgs as $m) {
                    if (! in_array($m, $bag->get($key), true)) {
                        $bag->add($key, $m);
                    }
                }
            }
            return $this->back($assignment)->withErrors($bag)->withInput();
        }
        $data = $validator->validated();

        $grid = collect(Review::CRITERIA)->keys()->mapWithKeys(fn ($k) => [$k => isset($data['grid'][$k]) ? (int) $data['grid'][$k] : null])->all();
        $complete = ! in_array(null, $grid, true);

        $review = $assignment->review ?? new Review(['assignment_id' => $assignment->id]);
        $review->fill([
            'verdict' => $data['verdict'] ?? null,
            'grid' => $grid,
            // Note sur 20 : somme des quatre critères (chacun sur 5).
            'score' => $complete ? array_sum($grid) : null,
            'comment_author' => filled($data['comment_author'] ?? null) ? $data['comment_author'] : null,
            'comment_confidential' => filled($data['comment_confidential'] ?? null) ? $data['comment_confidential'] : null,
        ]);

        if (! $submit) {
            $review->save();

            return $this->back($assignment)->with('success', __('Brouillon enregistré. Vous pourrez le compléter avant l\'envoi définitif.'));
        }

        $review->submitted_at = now();
        $review->save();
        $assignment->forceFill(['status' => ReviewAssignment::STATUS_DONE])->save();
        SubmissionWorkflow::log($assignment->submission, 'review_submitted',
            'Rapport rendu par '.$assignment->reviewer->fullName().' ('.(Review::VERDICTS[$review->verdict] ?? '').', '.$review->score.'/20).',
            auth()->user(), ['assignment_id' => $assignment->id, 'verdict' => $review->verdict]);
        EditorialMailer::notify('review_submitted', $assignment->submission, ['assignment' => $assignment]);

        return $this->back($assignment)->with('success', __('Votre rapport a été envoyé à la rédaction. Merci.'));
    }

    /** Manuscrit anonymisé uniquement, après acceptation de l'invitation, sous un nom de fichier neutre. */
    public function manuscript(ReviewAssignment $assignment, SubmissionFile $file)
    {
        $this->authorizeReviewer($assignment);
        abort_unless($assignment->canViewManuscript(), 403);
        abort_unless($file->submission_id === $assignment->submission_id && in_array($file->type, self::MANUSCRIPT_TYPES, true), 404);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        $ext = strtolower(pathinfo($file->path, PATHINFO_EXTENSION) ?: pathinfo($file->original_name, PATHINFO_EXTENSION));
        $neutral = $assignment->submission->matricule.'-v'.$file->version.($ext !== '' ? '.'.$ext : '');

        return Storage::disk('local')->download($file->path, $neutral);
    }

    public function message(Request $request, ReviewAssignment $assignment): RedirectResponse
    {
        $this->authorizeReviewer($assignment);
        if ($assignment->submission->stage === Submission::STAGE_WITHDRAWN) {
            return $this->back($assignment)->withErrors(['text' => __('Ce dossier a été retiré : vous n\'avez plus à l\'évaluer.')]);
        }
        if ($assignment->status === ReviewAssignment::STATUS_DECLINED) {
            return $this->back($assignment)->withErrors(['text' => __('Vous avez décliné cette invitation.')]);
        }
        $data = $request->validate(['text' => ['required', 'string', 'max:5000']], ['text.required' => __('Écrivez votre message.')]);

        $assignment->submission->messages()->create([
            'thread' => SubmissionMessage::THREAD_REVIEWER, 'assignment_id' => $assignment->id,
            'user_id' => auth()->id(), 'text' => trim($data['text']),
        ]);
        EditorialMailer::notify('message_posted', $assignment->submission, ['thread' => 'reviewer', 'assignment' => $assignment, 'from' => 'reviewer']);

        return redirect(route('espace.reviews.show', $assignment).'#messages')->with('success', __('Message envoyé à la rédaction.'));
    }

    private function authorizeReviewer(ReviewAssignment $assignment): void
    {
        abort_unless($assignment->reviewer_id === auth()->id(), 403);
    }

    private function back(ReviewAssignment $assignment): RedirectResponse
    {
        return redirect()->route('espace.reviews.show', $assignment);
    }
}
