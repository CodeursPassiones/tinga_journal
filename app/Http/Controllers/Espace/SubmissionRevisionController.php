<?php

namespace App\Http\Controllers\Espace;

use App\Exceptions\InvalidStageTransition;
use App\Http\Controllers\Controller;
use App\Models\Discipline;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionMessage;
use App\Support\EditorialMailer;
use App\Support\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Refonte G (#53), côté auteur : dépôt d'une version révisée (nouvelle version numérotée,
 * anciennes versions conservées) et messages avec la rédaction.
 */
class SubmissionRevisionController extends Controller
{
    public function create(Submission $submission)
    {
        $this->authorizeOwner($submission);
        if ($redirect = $this->unlessRevisions($submission)) {
            return $redirect;
        }
        $lastDecision = $submission->events()->orderByDesc('id')->where('type', 'decision')->first();

        return view('v2.pages.espace.submissions.revise', [
            'submission' => $submission,
            'disciplines' => Discipline::orderBy('name')->pluck('name', 'id'),
            'decisionMessage' => $lastDecision?->data['message'] ?? null,
            'nextVersion' => $this->nextVersion($submission),
            'limits' => config('tinga.submission_files'),
        ]);
    }

    public function store(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorizeOwner($submission);
        if ($redirect = $this->unlessRevisions($submission)) {
            return $redirect;
        }

        $cfg = config('tinga.submission_files.manuscript');
        $keywords = function (string $attribute, $value, \Closure $fail) {
            if ($value !== null && count(array_filter(array_map('trim', preg_split('/[,;]/', $value)), 'filled')) > 5) {
                $fail('Indiquez cinq mots-clés au maximum, séparés par des virgules.');
            }
        };
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255'],
            'abstract' => ['required', 'string', 'max:5000'],
            'abstract_en' => ['required', 'string', 'max:5000'],
            'keywords' => ['required', 'string', 'max:255', $keywords],
            'keywords_en' => ['required', 'string', 'max:255', $keywords],
            'discipline_id' => ['required', 'integer', 'exists:disciplines,id'],
            'response_text' => ['required', 'string', 'max:10000'],
            'manuscript' => ['required', 'file', 'mimes:'.implode(',', $cfg['extensions']), 'max:'.$cfg['max_kb']],
            'letter' => ['nullable', 'file', 'mimes:pdf,doc,docx,odt', 'max:5120'],
        ], [
            'title.required' => __('Indiquez le titre de l\'article.'),
            'title_en.required' => __('Indiquez le titre en anglais.'),
            'abstract.required' => __('Rédigez le résumé en français.'),
            'abstract_en.required' => __('Rédigez l\'abstract en anglais.'),
            'keywords.required' => __('Indiquez les mots-clés en français.'),
            'keywords_en.required' => __('Indiquez les mots-clés en anglais.'),
            'discipline_id.required' => __('Choisissez une discipline.'),
            'response_text.required' => __('Rédigez votre réponse aux demandes de la rédaction.'),
            'manuscript.required' => __('Déposez la version révisée anonymisée du manuscrit.'),
            'manuscript.mimes' => __('Le manuscrit doit être au format DOC, DOCX ou PDF.'),
            'manuscript.max' => 'Le manuscrit ne doit pas dépasser '.round($cfg['max_kb'] / 1024).' Mo.',
            'letter.mimes' => __('La lettre de réponse doit être au format PDF, DOC, DOCX ou ODT.'),
        ]);

        $version = $this->nextVersion($submission);
        $stored = [];
        try {
            $stored[] = $this->store1($submission, $request->file('manuscript'), SubmissionFile::TYPE_REVISION, $version);
            if ($request->hasFile('letter')) {
                $stored[] = $this->store1($submission, $request->file('letter'), SubmissionFile::TYPE_LETTER, $version);
            }

            $clean = fn (string $k) => implode(', ', array_filter(array_map('trim', preg_split('/[,;]/', $data[$k])), 'filled'));
            $submission->fill([
                'title' => $data['title'], 'title_en' => $data['title_en'],
                'abstract' => $data['abstract'], 'abstract_en' => $data['abstract_en'],
                'keywords' => $clean('keywords'), 'keywords_en' => $clean('keywords_en'),
                'discipline_id' => $data['discipline_id'],
            ])->save();

            // Retour en évaluation (la machine d'états n'autorise pas revisions -> received).
            app(SubmissionWorkflow::class)->transition(
                $submission, Submission::STAGE_IN_REVIEW, $request->user(),
                'Version révisée n° '.$version.' déposée.', 'revisions_submitted',
                ['revision_due_at' => null],
                ['version' => $version, 'response_text' => $data['response_text']]
            );
        } catch (InvalidStageTransition $e) {
            foreach ($stored as $f) {
                Storage::disk('local')->delete($f->path);
                $f->delete();
            }

            return redirect()->route('espace.submissions.show', $submission)
                ->withErrors(['locked' => __('Cette soumission n\'attend plus de révisions.')]);
        }
        EditorialMailer::notify('revisions_submitted', $submission, ['version' => $version]);

        return redirect()->route('espace.submissions.show', $submission)
            ->with('success', __('Votre version révisée (version :version) a été déposée. Les versions précédentes sont conservées.', ['version' => $version]));
    }

    public function message(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorizeOwner($submission);
        abort_if($submission->isDraft(), 404);
        if ($submission->stage === Submission::STAGE_WITHDRAWN) {
            return redirect()->route('espace.submissions.show', $submission)
                ->withErrors(['locked' => __('Cette soumission a été retirée : vous ne pouvez plus écrire à la rédaction.')]);
        }
        $data = $request->validate(['text' => ['required', 'string', 'max:5000']], ['text.required' => __('Écrivez votre message.')]);

        $submission->messages()->create(['thread' => SubmissionMessage::THREAD_AUTHOR, 'user_id' => auth()->id(), 'text' => trim($data['text'])]);
        EditorialMailer::notify('message_posted', $submission, ['thread' => 'author', 'from' => 'author']);

        return redirect(route('espace.submissions.show', $submission).'#messages')->with('success', __('Message envoyé à la rédaction.'));
    }

    private function store1(Submission $submission, $upload, string $type, int $version): SubmissionFile
    {
        $path = Storage::disk('local')->putFile('submissions/'.$submission->id, $upload);

        return $submission->files()->create([
            'type' => $type, 'version' => $version, 'path' => $path,
            'original_name' => mb_substr($upload->getClientOriginalName(), 0, 190),
            'size' => $upload->getSize(), 'uploaded_by' => auth()->id(),
        ]);
    }

    private function nextVersion(Submission $submission): int
    {
        return 1 + (int) $submission->files()->max('version');
    }

    private function authorizeOwner(Submission $submission): void
    {
        abort_unless($submission->user_id === auth()->id(), 403);
    }

    private function unlessRevisions(Submission $submission): ?RedirectResponse
    {
        if ($submission->stage === Submission::STAGE_REVISIONS) {
            return null;
        }

        return redirect()->route('espace.submissions.show', $submission)
            ->withErrors(['locked' => __('Aucune révision n\'est demandée pour cette soumission.')]);
    }
}
