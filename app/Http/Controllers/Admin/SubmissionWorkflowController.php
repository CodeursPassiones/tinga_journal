<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidStageTransition;
use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\SubmissionMessage;
use App\Models\User;
use App\Support\AccountInvitations;
use App\Support\ArticleDrafter;
use App\Support\EditorialMailer;
use App\Support\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Refonte G (#53) : actions de la rédaction sur une soumission (toutes en POST). Les changements
 * d'étape passent par SubmissionWorkflow ; chaque action journalise un événement.
 */
class SubmissionWorkflowController extends Controller
{
    public function __construct(private SubmissionWorkflow $workflow)
    {
    }

    // --- Étapes -----------------------------------------------------------------------------

    public function startReview(Submission $submission): RedirectResponse
    {
        return $this->guard($submission, function () use ($submission) {
            $this->workflow->transition($submission, Submission::STAGE_IN_REVIEW, auth()->user(), 'Dossier passé en évaluation.');
            EditorialMailer::notify('stage_changed', $submission, ['stage' => Submission::STAGE_IN_REVIEW]);

            return 'Le dossier est en évaluation.';
        });
    }

    /** Décision éditoriale (admin seulement : route protégée par `role:admin`). */
    public function decide(Request $request, Submission $submission): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(array_keys(Submission::DECISIONS))],
            'level' => ['nullable', 'required_if:decision,'.Submission::DECISION_REVISIONS, Rule::in(['minor', 'major'])],
            'due_at' => ['nullable', 'date', 'after:today'],
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'decision.required' => 'Choisissez une décision.',
            'level.required_if' => 'Indiquez si les révisions sont mineures ou majeures.',
            'due_at.after' => 'La date limite de révision doit être postérieure à aujourd\'hui.',
            'message.required' => 'Rédigez le message motivé destiné à l\'auteur.',
        ]);

        return $this->guard($submission, function () use ($submission, $data) {
            $decision = $data['decision'];
            $to = SubmissionWorkflow::stageForDecision($decision);
            $revisions = $decision === Submission::DECISION_REVISIONS;
            $level = $revisions ? $data['level'] : null;
            $text = 'Décision : '.mb_strtolower(Submission::DECISIONS[$decision]).($revisions ? ($level === 'major' ? ' (majeures)' : ' (mineures)') : '').'.';

            $this->workflow->transition($submission, $to, auth()->user(), $text, 'decision', [
                'decision' => $decision,
                'decided_at' => now(),
                'revision_due_at' => $revisions
                    ? (filled($data['due_at'] ?? null) ? \Carbon\Carbon::parse($data['due_at'])->endOfDay() : now()->addDays((int) config('tinga.workflow.revision_days', 30)))
                    : null,
            ], ['decision' => $decision, 'level' => $level, 'message' => $data['message']]);

            EditorialMailer::notify('decision', $submission, ['decision' => $decision, 'level' => $level, 'message' => $data['message']]);

            return 'Décision enregistrée : '.Submission::DECISIONS[$decision].'. L\'auteur en est informé.';
        });
    }

    public function withdraw(Request $request, Submission $submission): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);

        return $this->guard($submission, function () use ($submission, $data) {
            $this->workflow->transition($submission, Submission::STAGE_WITHDRAWN, auth()->user(), 'Soumission retirée par la rédaction.', 'withdrawn', [], ['reason' => $data['reason'] ?? null]);
            EditorialMailer::notify('stage_changed', $submission, ['stage' => Submission::STAGE_WITHDRAWN]);

            return 'La soumission est retirée.';
        });
    }

    // --- Évaluateurs ------------------------------------------------------------------------

    public function assign(Request $request, Submission $submission): RedirectResponse
    {
        $data = $request->validate([
            'reviewer_id' => ['required', 'integer'],
            'due_at' => ['nullable', 'date', 'after_or_equal:today'],
        ], [
            'reviewer_id.required' => 'Choisissez un évaluateur.',
            'due_at.after_or_equal' => 'L\'échéance ne peut pas être passée.',
        ]);
        $this->requireStage($submission, Submission::STAGE_IN_REVIEW, 'Passez d\'abord le dossier en évaluation pour assigner un évaluateur.');

        $reviewer = User::role('reviewer')->where('status', User::STATUS_ACTIVE)->find($data['reviewer_id']);
        if (! $reviewer) {
            return $this->back($submission)->withErrors(['reviewer_id' => 'Cet évaluateur n\'est pas disponible.']);
        }
        if ($error = $this->conflict($submission, $reviewer->email, $reviewer->id)) {
            return $this->back($submission)->withErrors(['reviewer_id' => $error]);
        }

        $assignment = $this->createAssignment($submission, $reviewer, $data['due_at'] ?? null);
        EditorialMailer::notify('reviewer_invited', $submission, ['assignment' => $assignment]);

        return $this->back($submission)->with('success', 'Évaluateur invité : '.$reviewer->fullName().'.');
    }

    /** Invite un nouvel évaluateur (compte invité de rôle `reviewer`, mécanisme du lot E) et l'assigne. */
    public function invite(Request $request, Submission $submission): RedirectResponse
    {
        $data = $request->validate([
            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'due_at' => ['nullable', 'date', 'after_or_equal:today'],
        ], [
            'firstname.required' => 'Indiquez le prénom de l\'évaluateur.',
            'lastname.required' => 'Indiquez le nom de l\'évaluateur.',
            'email.required' => 'Indiquez l\'adresse électronique de l\'évaluateur.',
            'email.email' => 'Cette adresse électronique n\'est pas valide.',
            'due_at.after_or_equal' => 'L\'échéance ne peut pas être passée.',
        ]);
        $this->requireStage($submission, Submission::STAGE_IN_REVIEW, 'Passez d\'abord le dossier en évaluation pour assigner un évaluateur.');
        $email = mb_strtolower(trim($data['email']));

        $existing = User::whereRaw('lower(email) = ?', [$email])->first();
        if ($existing && ! ($existing->status === User::STATUS_INVITED && $existing->hasRole('reviewer'))) {
            return $this->back($submission)->withErrors(['email' => 'Un compte existe déjà avec cette adresse : choisissez-le dans la liste des évaluateurs, ou demandez à la rédaction en chef de lui attribuer le rôle d\'évaluateur.']);
        }
        if ($error = $this->conflict($submission, $email, $existing?->id)) {
            return $this->back($submission)->withErrors(['email' => $error]);
        }

        $user = $existing ?? new User();
        if (! $existing) {
            $user->fill(['firstname' => trim($data['firstname']), 'lastname' => trim($data['lastname']), 'email' => $email]);
            // Mot de passe aléatoire inutilisable : l'invité choisira le sien via le lien signé.
            $user->password = bin2hex(random_bytes(24));
            $user->save();
            $user->assignRole('reviewer');
        }

        $assignment = $this->createAssignment($submission, $user, $data['due_at'] ?? null);
        $sent = AccountInvitations::send($user->fresh('roles'));

        return $this->back($submission)->with(
            $sent ? 'success' : 'warning',
            $sent ? 'Invitation envoyée à '.$email.' ; l\'évaluateur est assigné au dossier.' : 'L\'évaluateur est assigné mais l\'envoi du courriel d\'invitation a échoué : utilisez « Relancer » une fois la messagerie rétablie.'
        );
    }

    public function remind(ReviewAssignment $assignment): RedirectResponse
    {
        $submission = $assignment->submission;
        if (! in_array($assignment->status, [...ReviewAssignment::AWAITING_RESPONSE, ReviewAssignment::STATUS_ACCEPTED], true) || ! $assignment->submissionOpen()) {
            return $this->back($submission)->withErrors(['assignment' => 'Cette évaluation ne peut plus être relancée.']);
        }

        $assignment->forceFill([
            'reminded_at' => now(),
            'status' => $assignment->isAwaitingResponse() ? ReviewAssignment::STATUS_REMINDED : $assignment->status,
        ])->save();
        SubmissionWorkflow::log($submission, 'reviewer_reminded', 'Relance de l\'évaluateur '.$assignment->reviewer->fullName().'.', auth()->user(), ['assignment_id' => $assignment->id]);

        $reviewer = $assignment->reviewer;
        if ($reviewer->status === User::STATUS_INVITED) {
            // Compte pas encore activé : on renvoie le courriel d'activation (les anciens liens sont invalidés).
            AccountInvitations::send($reviewer->load('roles'));
        } else {
            EditorialMailer::notify('reviewer_reminded', $submission, ['assignment' => $assignment]);
        }

        return $this->back($submission)->with('success', 'Évaluateur relancé.');
    }

    public function updateDue(Request $request, ReviewAssignment $assignment): RedirectResponse
    {
        $data = $request->validate(['due_at' => ['required', 'date', 'after_or_equal:today']], [
            'due_at.required' => 'Indiquez la nouvelle échéance.',
            'due_at.after_or_equal' => 'L\'échéance ne peut pas être passée.',
        ]);
        $submission = $assignment->submission;
        if (in_array($assignment->status, [ReviewAssignment::STATUS_DONE, ReviewAssignment::STATUS_DECLINED], true)) {
            return $this->back($submission)->withErrors(['assignment' => 'L\'échéance d\'une évaluation rendue ou déclinée ne peut plus changer.']);
        }

        $assignment->forceFill(['due_at' => $data['due_at']])->save();
        SubmissionWorkflow::log($submission, 'review_due_changed', 'Échéance de '.$assignment->reviewer->fullName().' fixée au '.$assignment->due_at->translatedFormat('j F Y').'.', auth()->user(), ['assignment_id' => $assignment->id]);

        return $this->back($submission)->with('success', 'Échéance mise à jour.');
    }

    public function removeReviewer(ReviewAssignment $assignment): RedirectResponse
    {
        $submission = $assignment->submission;
        if ($assignment->status === ReviewAssignment::STATUS_DONE || $assignment->review?->submitted_at) {
            return $this->back($submission)->withErrors(['assignment' => 'Un rapport déjà rendu ne peut pas être retiré du dossier.']);
        }

        $name = $assignment->reviewer->fullName();
        SubmissionWorkflow::log($submission, 'reviewer_removed', 'Évaluateur retiré du dossier : '.$name.'.', auth()->user(), ['reviewer_id' => $assignment->reviewer_id]);
        SubmissionMessage::where('assignment_id', $assignment->id)->update(['assignment_id' => null]); // le fil reste de type « reviewer » : jamais visible de l'auteur
        $assignment->delete(); // un éventuel brouillon de rapport est supprimé avec l'assignation

        return $this->back($submission)->with('success', 'Évaluateur retiré du dossier.');
    }

    // --- Messages ---------------------------------------------------------------------------

    public function authorMessage(Request $request, Submission $submission): RedirectResponse
    {
        $text = $this->messageText($request);
        $submission->messages()->create(['thread' => SubmissionMessage::THREAD_AUTHOR, 'user_id' => auth()->id(), 'text' => $text]);
        EditorialMailer::notify('message_posted', $submission, ['thread' => 'author', 'from' => 'staff']);

        return $this->back($submission, '#messages-auteur')->with('success', 'Message envoyé à l\'auteur.');
    }

    public function reviewerMessage(Request $request, ReviewAssignment $assignment): RedirectResponse
    {
        $text = $this->messageText($request);
        $submission = $assignment->submission;
        $submission->messages()->create([
            'thread' => SubmissionMessage::THREAD_REVIEWER, 'assignment_id' => $assignment->id,
            'user_id' => auth()->id(), 'text' => $text,
        ]);
        EditorialMailer::notify('message_posted', $submission, ['thread' => 'reviewer', 'assignment' => $assignment, 'from' => 'staff']);

        return $this->back($submission, '#evaluation-'.$assignment->id)->with('success', 'Message envoyé à l\'évaluateur.');
    }

    // --- Passage en article -----------------------------------------------------------------

    public function prepareArticle(Request $request, Submission $submission, ArticleDrafter $drafter): RedirectResponse
    {
        $data = $request->validate(['issue_id' => ['required', 'integer', 'exists:issues,id']], [
            'issue_id.required' => 'Choisissez le numéro de destination.',
            'issue_id.exists' => 'Ce numéro n\'existe pas.',
        ]);

        try {
            $article = $drafter->draft($submission, Issue::findOrFail($data['issue_id']), auth()->user());
        } catch (\DomainException $e) {
            return $this->back($submission)->withErrors(['issue_id' => $e->getMessage()]);
        }

        return $this->back($submission)->with('success', 'Article brouillon créé (non publié) dans le numéro choisi. La mise en forme et la publication se font dans l\'éditeur d\'article.');
    }

    // --- Outils -----------------------------------------------------------------------------

    /** Exécute une action de changement d'étape en traduisant une transition refusée en message. */
    private function guard(Submission $submission, \Closure $action): RedirectResponse
    {
        try {
            $message = $action();
        } catch (InvalidStageTransition $e) {
            return $this->back($submission)->withErrors(['stage' => 'Cette action n\'est pas possible depuis l\'étape « '.(Submission::STAGES[$e->from] ?? $e->from).' ».']);
        }

        return $this->back($submission)->with('success', $message);
    }

    private function back(Submission $submission, string $anchor = ''): RedirectResponse
    {
        return redirect(route('admin.submissions.show', $submission).$anchor);
    }

    private function requireStage(Submission $submission, string $stage, string $message): void
    {
        if ($submission->stage !== $stage) {
            throw \Illuminate\Validation\ValidationException::withMessages(['stage' => $message]);
        }
    }

    /** Conflit d'intérêts évident : l'auteur ou un co-auteur ne peut pas évaluer sa propre soumission ; déjà assigné. */
    private function conflict(Submission $submission, string $email, ?int $userId): ?string
    {
        $email = mb_strtolower($email);
        $emails = collect($submission->coauthors ?? [])->pluck('email')->push($submission->author->email)
            ->filter()->map(fn ($e) => mb_strtolower($e));
        if (($userId && $userId === $submission->user_id) || $emails->contains($email)) {
            return 'L\'auteur ou un co-auteur ne peut pas évaluer sa propre soumission.';
        }
        if ($userId && $submission->assignments()->where('reviewer_id', $userId)->where('round', $submission->currentRound())->exists()) {
            return 'Cet évaluateur est déjà assigné à ce dossier pour ce tour d\'évaluation.';
        }

        return null;
    }

    private function createAssignment(Submission $submission, User $reviewer, ?string $due): ReviewAssignment
    {
        $dueAt = $due ? \Carbon\Carbon::parse($due) : now()->addDays((int) config('tinga.workflow.review_days', 30));
        $assignment = $submission->assignments()->create([
            'reviewer_id' => $reviewer->id,
            'status' => ReviewAssignment::STATUS_INVITED,
            'round' => $round = $submission->currentRound(),
            'due_at' => $dueAt->toDateString(),
        ]);
        SubmissionWorkflow::log($submission, 'reviewer_assigned', 'Évaluateur invité : '.$reviewer->fullName().' (tour '.$round.', échéance le '.$dueAt->translatedFormat('j F Y').').', auth()->user(), ['assignment_id' => $assignment->id, 'reviewer_id' => $reviewer->id, 'round' => $round]);

        return $assignment;
    }

    private function messageText(Request $request): string
    {
        return trim($request->validate(['text' => ['required', 'string', 'max:5000']], ['text.required' => 'Écrivez votre message.'])['text']);
    }
}
