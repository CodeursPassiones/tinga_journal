<?php

namespace App\Http\Controllers\Espace;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\Discipline;
use App\Models\Submission;
use App\Support\EditorialMailer;
use App\Models\SubmissionEvent;
use App\Models\SubmissionFile;
use App\Rules\Orcid;
use App\Support\ReviewsForAuthor;
use App\Support\SubmissionSubmitter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Refonte F (#52) : assistant de soumission en 4 étapes (brouillon enregistré à chaque étape),
 * liste « Mes soumissions », détail, retrait, suppression d'un brouillon, téléchargement contrôlé.
 */
class SubmissionController extends Controller
{
    public const STEPS = [1 => 'Article', 2 => 'Auteurs', 3 => 'Fichiers', 4 => 'Déclarations et envoi'];
    private const DISK = 'local';

    // --- Liste, détail ----------------------------------------------------------------------

    public function index()
    {
        $submissions = Submission::ownedBy(auth()->user())->with('discipline')
            ->orderByDesc('updated_at')->orderByDesc('id')->paginate(15);

        return view('v2.pages.espace.submissions.index', compact('submissions'));
    }

    public function show(Submission $submission)
    {
        $this->authorizeOwner($submission);
        if ($submission->isDraft()) {
            return redirect()->route('espace.submissions.step', [$submission, 1]);
        }
        $submission->load('discipline', 'call', 'files');
        $events = $submission->events()->orderByDesc('id')->whereIn('type', SubmissionEvent::AUTHOR_VISIBLE)->get();
        // Refonte G : fil auteur <-> rédaction (jamais le fil des évaluateurs) et avis anonymisés.
        $messages = $submission->messages()->authorThread()->oldest()->get();
        $submission->messages()->authorThread()->whereNull('read_at')->where('user_id', '!=', auth()->id())->update(['read_at' => now()]);
        $reviews = ReviewsForAuthor::for($submission);
        $decision = $events->firstWhere('type', 'decision');

        return view('v2.pages.espace.submissions.show', compact('submission', 'events', 'messages', 'reviews', 'decision'));
    }

    // --- Assistant --------------------------------------------------------------------------

    public function create(Request $request)
    {
        $this->authorizeAuthor();
        $submission = new Submission(['language' => 'fr', 'article_type' => 'research']);
        // Préremplissage par appel : seulement si l'appel est ouvert.
        if ($callId = (int) $request->query('call')) {
            if (Call::open()->whereKey($callId)->exists()) {
                $submission->call_id = $callId;
            }
        }

        return view('v2.pages.espace.submissions.step1', $this->step1Data($submission));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAuthor();
        $lenient = $request->input('action') === 'save';
        $data = $request->validate($this->step1Rules(new Submission(), $lenient), $this->messages());

        $submission = new Submission($this->step1Attributes($data));
        $submission->user_id = auth()->id();
        $submission->stage = Submission::STAGE_DRAFT;
        $submission->save();

        return redirect()->route('espace.submissions.step', [$submission, $request->input('action') === 'save' ? 1 : 2])
            ->with('success', __('Brouillon enregistré.'));
    }

    public function step(Submission $submission, int $step)
    {
        $this->authorizeDraft($submission);
        abort_unless(isset(self::STEPS[$step]), 404);
        if ($redirect = $this->lockedRedirect($submission)) {
            return $redirect;
        }

        $data = match ($step) {
            1 => $this->step1Data($submission),
            2 => $this->step2Data($submission),
            3 => ['submission' => $submission->load('files'), 'limits' => config('tinga.submission_files')],
            4 => ['submission' => $submission->load('files', 'discipline', 'call'), 'decl' => $submission->declarations ?? []],
        };

        return view('v2.pages.espace.submissions.step'.$step, $data + ['step' => $step, 'steps' => self::STEPS, 'submission' => $submission]);
    }

    public function save(Request $request, Submission $submission, int $step): RedirectResponse
    {
        $this->authorizeDraft($submission);
        abort_unless(isset(self::STEPS[$step]), 404);
        if ($redirect = $this->lockedRedirect($submission)) {
            return $redirect;
        }

        $action = (string) $request->input('action', 'next');
        // « Suivant » et « Envoyer » exigent une étape complète ; « Enregistrer » et « Précédent » acceptent l'incomplet.
        $lenient = in_array($action, ['save', 'prev', 'add_coauthor'], true) || str_starts_with($action, 'remove_coauthor_');

        match ($step) {
            1 => $this->saveStep1($request, $submission, $lenient),
            2 => $this->saveStep2($request, $submission, $lenient, $action),
            3 => $this->saveStep3($request, $submission, $lenient),
            4 => $this->saveStep4($request, $submission, $action === 'submit'),
        };

        if ($step === 4 && $action === 'submit') {
            if ($missing = $this->incompleteReasons($submission->refresh())) {
                return redirect()->route('espace.submissions.step', [$submission, 4])->withErrors($missing);
            }
            app(SubmissionSubmitter::class)->submit($submission, $request->user());

            return redirect()->route('espace.submissions.show', $submission)
                ->with('success', __('Votre soumission a été envoyée sous le matricule :matricule. Un accusé de réception vous est adressé par courriel.', ['matricule' => $submission->matricule]));
        }

        if ($action === 'add_coauthor') {
            return redirect()->route('espace.submissions.step', [$submission, 2, 'extra' => 1]);
        }
        $target = match (true) {
            $action === 'prev' => max(1, $step - 1),
            $action === 'next' => min(4, $step + 1),
            default => $step, // enregistrer, retrait d'un co-auteur
        };

        return redirect()->route('espace.submissions.step', [$submission, $target])
            ->with('success', $target === $step ? 'Brouillon enregistré.' : null);
    }

    // --- Étape 1 : métadonnées --------------------------------------------------------------

    private function step1Data(Submission $submission): array
    {
        $calls = Call::open()->orderBy('deadline')->get();
        if ($submission->call_id && ! $calls->contains('id', $submission->call_id)) {
            $calls->push(Call::find($submission->call_id));
        }

        return [
            'submission' => $submission,
            'step' => 1,
            'steps' => self::STEPS,
            'calls' => $calls->filter(),
            'disciplines' => Discipline::orderBy('name')->pluck('name', 'id'),
            'languages' => Submission::languages(),
            'types' => Submission::ARTICLE_TYPES,
        ];
    }

    private function step1Rules(Submission $submission, bool $lenient): array
    {
        $req = $lenient ? 'nullable' : 'required';
        $keywords = fn () => function (string $attribute, $value, \Closure $fail) {
            if ($value !== null && count(self::splitKeywords($value)) > 5) {
                $fail('Indiquez cinq mots-clés au maximum, séparés par des virgules.');
            }
        };

        return [
            'title' => [$req, 'string', 'max:255'],
            'title_en' => [$req, 'string', 'max:255'],
            'abstract' => [$req, 'string', 'max:5000'],
            'abstract_en' => [$req, 'string', 'max:5000'],
            'keywords' => [$req, 'string', 'max:255', $keywords()],
            'keywords_en' => [$req, 'string', 'max:255', $keywords()],
            'discipline_id' => [$req, 'integer', 'exists:disciplines,id'],
            'language' => [$req, Rule::in(array_keys(Submission::languages()))],
            'article_type' => [$req, Rule::in(array_keys(Submission::ARTICLE_TYPES))],
            'call_id' => ['nullable', 'integer', function (string $attribute, $value, \Closure $fail) use ($submission) {
                $keep = $submission->exists && (int) $submission->call_id === (int) $value;
                if (! $keep && ! Call::open()->whereKey($value)->exists()) {
                    $fail('Cet appel à contributions n\'est pas ouvert.');
                }
            }],
        ];
    }

    private function step1Attributes(array $data): array
    {
        $out = [];
        foreach (['title', 'title_en', 'abstract', 'abstract_en', 'keywords', 'keywords_en', 'discipline_id', 'language', 'article_type', 'call_id'] as $key) {
            $out[$key] = filled($data[$key] ?? null) ? $data[$key] : null;
        }
        foreach (['keywords', 'keywords_en'] as $key) {
            if ($out[$key] !== null) {
                $out[$key] = implode(', ', self::splitKeywords($out[$key]));
            }
        }

        return $out;
    }

    private function saveStep1(Request $request, Submission $submission, bool $lenient): void
    {
        $data = $request->validate($this->step1Rules($submission, $lenient), $this->messages());
        $submission->fill($this->step1Attributes($data))->save();
    }

    // --- Étape 2 : auteurs ------------------------------------------------------------------

    private function step2Data(Submission $submission): array
    {
        $rows = array_values($submission->coauthors ?? []);
        $extra = max(0, min(5, (int) request()->query('extra', 0)));
        for ($i = 0; $i < $extra; $i++) {
            $rows[] = ['name' => '', 'email' => '', 'institution' => '', 'orcid' => '', 'order' => count($rows) + 1];
        }

        return ['submission' => $submission, 'author' => auth()->user(), 'coauthors' => $rows];
    }

    private function saveStep2(Request $request, Submission $submission, bool $lenient, string $action): void
    {
        $rows = [];
        $removeIndex = str_starts_with($action, 'remove_coauthor_') ? (int) substr($action, strlen('remove_coauthor_')) : null;
        $corresponding = $request->input('corresponding', 'me');
        foreach ((array) $request->input('coauthors', []) as $i => $row) {
            if ($removeIndex !== null && (int) $i === $removeIndex) {
                continue;
            }
            $row = array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) $row);
            if (! array_filter([$row['name'] ?? '', $row['email'] ?? '', $row['institution'] ?? '', $row['orcid'] ?? ''], 'filled')) {
                continue; // ligne vide ignorée
            }
            $row['orcid'] = Orcid::normalize($row['orcid'] ?? '') ?: '';
            $row['key'] = (string) $i;
            $rows[] = $row;
        }

        $input = ['coauthors' => $rows];
        $v = Validator::make($input, [
            'coauthors' => ['array', 'max:15'],
            'coauthors.*.name' => ['required', 'string', 'max:150'],
            'coauthors.*.email' => [$lenient ? 'nullable' : 'required', 'email', 'max:190'],
            'coauthors.*.institution' => ['nullable', 'string', 'max:190'],
            'coauthors.*.orcid' => ['nullable', new Orcid()],
            'coauthors.*.order' => ['nullable', 'integer', 'min:1', 'max:99'],
        ], [
            'coauthors.*.name.required' => __('Indiquez le nom de chaque co-auteur.'),
            'coauthors.*.email.required' => __('Indiquez le courriel de chaque co-auteur.'),
            'coauthors.*.email.email' => __('Un courriel de co-auteur n\'est pas valide.'),
            'coauthors.max' => __('Quinze co-auteurs au maximum.'),
        ]);
        $v->validate();

        usort($rows, fn ($a, $b) => ((int) ($a['order'] ?? 99)) <=> ((int) ($b['order'] ?? 99)));
        $clean = [];
        foreach ($rows as $n => $row) {
            $clean[] = [
                'name' => $row['name'],
                'email' => $row['email'] ?? '',
                'institution' => $row['institution'] ?? '',
                'orcid' => $row['orcid'] ?? '',
                'order' => $n + 2, // l'auteur connecté est toujours en première position
                'corresponding' => $corresponding !== 'me' && (string) $corresponding === $row['key'],
            ];
        }
        $submission->coauthors = $clean;
        $submission->save();
    }

    // --- Étape 3 : fichiers -----------------------------------------------------------------

    private function saveStep3(Request $request, Submission $submission, bool $lenient): void
    {
        $cfg = config('tinga.submission_files');
        $rules = [];
        foreach (['manuscript', 'title_page'] as $key) {
            $rules[$key] = ['nullable', 'file', 'mimes:'.implode(',', $cfg[$key]['extensions']), 'max:'.$cfg[$key]['max_kb']];
        }
        $rules['supplementary'] = ['nullable', 'array', 'max:'.$cfg['supplementary']['max_count']];
        $rules['supplementary.*'] = ['file', 'mimes:'.implode(',', $cfg['supplementary']['extensions']), 'max:'.$cfg['supplementary']['max_kb']];

        $hasManuscript = $submission->files()->where('type', SubmissionFile::TYPE_MANUSCRIPT)->exists();
        if (! $lenient && ! $hasManuscript) {
            $rules['manuscript'][0] = 'required';
        }
        $request->validate($rules, [
            'manuscript.required' => __('Déposez votre manuscrit anonymisé.'),
            'manuscript.mimes' => __('Le manuscrit doit être au format DOC, DOCX ou PDF.'),
            'manuscript.max' => 'Le manuscrit ne doit pas dépasser '.round($cfg['manuscript']['max_kb'] / 1024).' Mo.',
            'manuscript.uploaded' => __('Le manuscrit n\'a pas pu être envoyé (fichier trop volumineux ?).'),
            'title_page.mimes' => __('La page de titre doit être au format DOC, DOCX ou PDF.'),
            'title_page.max' => 'La page de titre ne doit pas dépasser '.round($cfg['title_page']['max_kb'] / 1024).' Mo.',
            'supplementary.max' => __('Cinq fichiers complémentaires au maximum.'),
            'supplementary.*.mimes' => __('Un fichier complémentaire a un format non accepté.'),
            'supplementary.*.max' => 'Un fichier complémentaire dépasse '.round($cfg['supplementary']['max_kb'] / 1024).' Mo.',
        ]);

        $existing = $submission->files()->where('type', SubmissionFile::TYPE_SUPPLEMENTARY)->count();
        $new = array_filter((array) $request->file('supplementary', []));
        if ($existing + count($new) > $cfg['supplementary']['max_count']) {
            throw ValidationException::withMessages(['supplementary' => __('Cinq fichiers complémentaires au maximum.')]);
        }

        foreach (['manuscript' => SubmissionFile::TYPE_MANUSCRIPT, 'title_page' => SubmissionFile::TYPE_TITLE_PAGE] as $field => $type) {
            if ($request->hasFile($field)) {
                $submission->files()->where('type', $type)->get()->each(fn ($f) => $this->deleteFile($f));
                $this->storeFile($submission, $request->file($field), $type);
            }
        }

        foreach ($new as $file) {
            $this->storeFile($submission, $file, SubmissionFile::TYPE_SUPPLEMENTARY);
        }
    }

    public function destroyFile(SubmissionFile $file): RedirectResponse
    {
        $submission = $file->submission;
        $this->authorizeDraft($submission);
        if ($redirect = $this->lockedRedirect($submission)) {
            return $redirect;
        }
        $this->deleteFile($file);

        return redirect()->route('espace.submissions.step', [$submission, 3])->with('success', __('Fichier supprimé.'));
    }

    public function download(SubmissionFile $file)
    {
        $user = auth()->user();
        abort_unless($file->submission->user_id === $user->id || $user->hasAnyRole(['admin', 'manager']), 403);
        abort_unless(Storage::disk(self::DISK)->exists($file->path), 404);

        return Storage::disk(self::DISK)->download($file->path, $file->original_name);
    }

    private function storeFile(Submission $submission, $upload, string $type): SubmissionFile
    {
        // putFile : nom de fichier aléatoire ; le nom d'origine n'est conservé qu'en base.
        $path = Storage::disk(self::DISK)->putFile('submissions/'.$submission->id, $upload);

        return $submission->files()->create([
            'type' => $type,
            'version' => 1,
            'path' => $path,
            'original_name' => mb_substr($upload->getClientOriginalName(), 0, 190),
            'size' => $upload->getSize(),
            'uploaded_by' => auth()->id(),
        ]);
    }

    private function deleteFile(SubmissionFile $file): void
    {
        Storage::disk(self::DISK)->delete($file->path);
        $file->delete();
    }

    // --- Étape 4 : déclarations et envoi ----------------------------------------------------

    private function saveStep4(Request $request, Submission $submission, bool $strict): void
    {
        $rules = array_map(fn () => [$strict ? 'accepted' : 'boolean'], Submission::DECLARATIONS);
        $rules += [
            'conflict' => [$strict ? 'required' : 'nullable', Rule::in(['yes', 'no'])],
            'conflict_text' => [$request->input('conflict') === 'yes' && $strict ? 'required' : 'nullable', 'string', 'max:2000'],
            'funding' => ['nullable', 'string', 'max:2000'],
        ];
        $data = $request->validate($rules, [
            'original.accepted' => __('Confirmez l\'originalité du texte et sa non-soumission ailleurs.'),
            'anonymized.accepted' => __('Confirmez que le manuscrit est anonymisé.'),
            'rights.accepted' => __('Confirmez que vous disposez des droits sur le manuscrit.'),
            'terms.accepted' => __('Vous devez accepter les conditions d\'utilisation et la politique de confidentialité.'),
            'conflict.required' => __('Indiquez si vous avez un conflit d\'intérêts.'),
            'conflict_text.required' => __('Décrivez le conflit d\'intérêts.'),
        ]);

        $out = [];
        foreach (array_keys(Submission::DECLARATIONS) as $key) {
            $out[$key] = $request->boolean($key);
        }
        $out['conflict'] = $data['conflict'] ?? null;
        $out['conflict_text'] = ($data['conflict'] ?? null) === 'yes' ? ($data['conflict_text'] ?? null) : null;
        $out['funding'] = filled($data['funding'] ?? null) ? $data['funding'] : null;

        $submission->declarations = $out;
        $submission->declarations_at = $strict ? now() : $submission->declarations_at;
        $submission->save();
    }

    /** Contrôle final avant envoi : les étapes 1 à 3 doivent être complètes. */
    private function incompleteReasons(Submission $submission): array
    {
        $errors = [];
        $step1 = Validator::make($submission->only(['title', 'title_en', 'abstract', 'abstract_en', 'keywords', 'keywords_en', 'discipline_id', 'language', 'article_type']),
            array_diff_key($this->step1Rules($submission, false), ['call_id' => 1]), $this->messages());
        foreach ($step1->errors()->all() as $m) {
            $errors[] = 'Étape 1 : '.$m;
        }
        foreach (($submission->coauthors ?? []) as $c) {
            if (blank($c['name'] ?? null) || blank($c['email'] ?? null)) {
                $errors[] = 'Étape 2 : le nom et le courriel de chaque co-auteur sont requis.';
                break;
            }
        }
        if (! $submission->files()->where('type', SubmissionFile::TYPE_MANUSCRIPT)->exists()) {
            $errors[] = 'Étape 3 : déposez votre manuscrit anonymisé.';
        }

        return $errors;
    }

    // --- Retrait, suppression ---------------------------------------------------------------

    public function withdraw(Submission $submission): RedirectResponse
    {
        $this->authorizeOwner($submission);
        if ($submission->stage !== Submission::STAGE_RECEIVED) {
            return redirect()->route('espace.submissions.show', $submission)
                ->withErrors(['withdraw' => __('Le retrait n\'est possible que tant que la soumission est à l\'étape « Reçue ».')]);
        }

        $submission->forceFill(['stage' => Submission::STAGE_WITHDRAWN, 'stage_changed_at' => now()])->save();
        SubmissionEvent::create([
            'submission_id' => $submission->id,
            'type' => 'withdrawn',
            'text' => 'Soumission retirée par l\'auteur.',
            'user_id' => auth()->id(),
            'data' => ['stage' => Submission::STAGE_WITHDRAWN],
        ]);
        EditorialMailer::notify('submission_withdrawn', $submission);

        return redirect()->route('espace.submissions.show', $submission)->with('success', __('Votre soumission a été retirée.'));
    }

    public function destroy(Submission $submission): RedirectResponse
    {
        $this->authorizeDraft($submission);
        if ($redirect = $this->lockedRedirect($submission)) {
            return $redirect;
        }
        $submission->files->each(fn ($f) => Storage::disk(self::DISK)->delete($f->path));
        $submission->delete();

        return redirect()->route('espace.submissions.index')->with('success', __('Brouillon supprimé.'));
    }

    // --- Droits -----------------------------------------------------------------------------

    private function authorizeAuthor(): void
    {
        $user = auth()->user();
        abort_unless($user->hasRole('author') && $user->status === 'active', 403);
    }

    private function authorizeOwner(Submission $submission): void
    {
        abort_unless($submission->user_id === auth()->id(), 403);
    }

    private function authorizeDraft(Submission $submission): void
    {
        $this->authorizeAuthor();
        $this->authorizeOwner($submission);
    }

    /** Un envoi est définitif : une soumission envoyée n'est plus modifiable par l'assistant. */
    private function lockedRedirect(Submission $submission): ?RedirectResponse
    {
        if ($submission->isDraft()) {
            return null;
        }

        return redirect()->route('espace.submissions.show', $submission)
            ->withErrors(['locked' => __('Cette soumission a été envoyée : elle n\'est plus modifiable.')]);
    }

    private static function splitKeywords(string $value): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;]/', $value)), 'filled'));
    }

    private function messages(): array
    {
        return [
            'title.required' => __('Indiquez le titre de l\'article.'),
            'title_en.required' => __('Indiquez le titre en anglais.'),
            'abstract.required' => __('Rédigez le résumé en français.'),
            'abstract_en.required' => __('Rédigez l\'abstract en anglais.'),
            'keywords.required' => __('Indiquez les mots-clés en français.'),
            'keywords_en.required' => __('Indiquez les mots-clés en anglais.'),
            'discipline_id.required' => __('Choisissez une discipline.'),
            'discipline_id.exists' => __('Cette discipline n\'existe pas.'),
            'language.required' => __('Choisissez la langue de l\'article.'),
            'language.in' => __('Cette langue n\'est pas proposée.'),
            'article_type.required' => __('Choisissez le type d\'article.'),
            'article_type.in' => __('Ce type d\'article n\'est pas proposé.'),
        ];
    }
}
