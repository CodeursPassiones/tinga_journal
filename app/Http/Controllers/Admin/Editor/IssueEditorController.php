<?php

namespace App\Http\Controllers\Admin\Editor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Issues\PublicationController;
use App\Http\Requests\IssueEditorRequest;
use App\Models\Article;
use App\Models\Issue;
use App\Models\Volume;
use App\Services\DoiGenerator;
use App\Services\IssuePublisher;
use App\Support\ArticleReadiness;
use App\Support\IssueLabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Refonte I (#55) : numéros en administration v2 (création, sommaire, aperçu ; publication réservée à `admin`). */
class IssueEditorController extends Controller
{
    public function index()
    {
        $issues = Issue::with('volume')->withCount('articles')->orderByDesc('id')->paginate(20);

        return view('v2.pages.admin.issues-v2.index', ['issues' => $issues]);
    }

    public function create(Request $request)
    {
        $issue = new Issue(['status' => Issue::STATUS_DRAFT, 'type' => Issue::TYPE_PERIODICAL, 'volume_id' => $request->integer('volume_id') ?: null]);

        return $this->form($issue);
    }

    public function store(IssueEditorRequest $request): RedirectResponse
    {
        $issue = DB::transaction(function () use ($request) {
            $issue = Issue::create($this->attributes($request) + ['status' => Issue::STATUS_DRAFT, 'publication_date' => $request->input('publication_date') ?: now()->toDateString()]);
            // Le modèle numérote à la création (compteur global historique) ; le numéro saisi est affiché (#72).
            if ($request->filled('number')) {
                $issue->forceFill(['number' => (string) $request->integer('number'), 'display_number' => $request->integer('number')])->save();
            }
            $this->saveFiles($request, $issue);

            return $issue;
        });

        return redirect()->route('admin.issues-v2.edit', $issue)->with('success', 'Numéro créé en brouillon. Rattachez ses articles puis publiez-le.');
    }

    public function edit(Issue $issue)
    {
        return $this->form($issue);
    }

    public function update(IssueEditorRequest $request, Issue $issue): RedirectResponse
    {
        $errors = null;
        DB::transaction(function () use ($request, $issue, &$errors) {
            $data = $this->attributes($request);
            if ($request->filled('publication_date')) {
                $data['publication_date'] = $request->input('publication_date');
            }
            $issue->update($data);
            if ($request->filled('number') && $request->integer('number') !== IssueLabel::issueNumber($issue)) {
                $issue->forceFill(['number' => (string) $request->integer('number'), 'display_number' => $request->integer('number')])->save();
            }
            $this->saveFiles($request, $issue);
            $errors = $this->syncSummary($request, $issue);
        });

        $redirect = redirect()->route('admin.issues-v2.edit', $issue);

        return $errors ? $redirect->withErrors(['attach_article_id' => $errors]) : $redirect->with('success', 'Numéro enregistré.');
    }

    /** Aperçu de la page publique, réservé à la rédaction : tous les articles du numéro, même non publiés. */
    public function preview(Issue $issue)
    {
        $issue->load('volume');
        $articles = Article::where('issue_id', $issue->id)->with(['discipline', 'files', 'articleUsers.user'])->get();

        return app(PublicationController::class)->render($issue, $articles, true);
    }

    public function destroy(Request $request, Issue $issue): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Cochez la case de confirmation pour supprimer ce numéro.']);

        if ($issue->status === Issue::STATUS_PUBLISHED || $issue->articles()->exists()) {
            return redirect()->route('admin.issues-v2.edit', $issue)
                ->withErrors(['issue' => 'Un numéro publié ou contenant des articles ne peut pas être supprimé.']);
        }
        $this->deleteStored($issue->cover_path);
        $this->deleteStored($issue->full_pdf_path);
        $issue->delete();

        return redirect()->route('admin.issues-v2.index')->with('success', 'Numéro supprimé.');
    }

    public function publish(Request $request, Issue $issue, IssuePublisher $publisher): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Cochez la case de confirmation pour publier ce numéro.']);

        try {
            $result = $publisher->publish($issue, $request->user());
        } catch (\DomainException $e) {
            return redirect()->route('admin.issues-v2.edit', $issue)->withErrors(['publish' => $e->getMessage()]);
        }

        $message = $result['published'].' article(s) publié(s)';
        if ($result['submissions']) {
            $message .= ', '.$result['submissions'].' soumission(s) passée(s) à « Publiée »';
        }
        $message .= '. Numéro publié.';
        if ($result['skipped']) {
            $message .= ' Non publiés faute d\'éléments : '.implode(' ; ', $result['skipped']).'.';
        }

        return redirect()->route('admin.issues-v2.edit', $issue)->with('success', $message);
    }

    public function unpublish(Request $request, Issue $issue, IssuePublisher $publisher): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Cochez la case de confirmation pour dépublier ce numéro.']);

        try {
            $hidden = $publisher->unpublish($issue);
        } catch (\DomainException $e) {
            return redirect()->route('admin.issues-v2.edit', $issue)->withErrors(['publish' => $e->getMessage()]);
        }

        return redirect()->route('admin.issues-v2.edit', $issue)
            ->with('success', 'Numéro repassé en brouillon ('.$hidden.' article(s) masqués du public ; aucune donnée supprimée).');
    }

    // --- Outils -----------------------------------------------------------------------------

    private function form(Issue $issue)
    {
        $issue->load('volume');
        $articles = $issue->exists ? $this->sortedArticles($issue) : collect();
        $articles->each(fn ($a) => $a->setAttribute('missing', ArticleReadiness::missing($a)));

        return view('v2.pages.admin.issues-v2.form', [
            'issue' => $issue,
            'volumes' => Volume::orderByDesc('year')->orderByDesc('id')->get(),
            'types' => Issue::TYPES,
            'articles' => $articles,
            'candidates' => $issue->exists
                ? Article::with('issue')->where('issue_id', '!=', $issue->id)->where('status', '!=', 'PUBLISHED')->orderByDesc('id')->limit(200)->get()
                : collect(),
            'doiEnabled' => app(DoiGenerator::class)->enabled(),
        ]);
    }

    private function sortedArticles(Issue $issue)
    {
        return Article::where('issue_id', $issue->id)->get()
            ->sortBy(fn ($a) => [$a->order_in_issue ?: PHP_INT_MAX, Str::lower(Str::ascii((string) $a->title)), $a->id])->values();
    }

    private function attributes(IssueEditorRequest $request): array
    {
        $data = $request->safe()->only(['volume_id', 'type', 'title', 'description', 'director', 'published_label']);

        return array_map(fn ($v) => $v === '' ? null : $v, $data);
    }

    /** Couverture (image) et PDF complet (taille enregistrée), sur le disque public. */
    private function saveFiles(IssueEditorRequest $request, Issue $issue): void
    {
        $update = [];
        if ($request->hasFile('cover')) {
            $update['cover_path'] = $request->file('cover')->store('issues/covers', 'public');
        } elseif ($request->boolean('remove_cover')) {
            $update['cover_path'] = null;
        }
        if ($request->hasFile('full_pdf')) {
            $file = $request->file('full_pdf');
            $update['full_pdf_size'] = $file->getSize();
            $update['full_pdf_path'] = $file->store('issues/pdf', 'public');
        } elseif ($request->boolean('remove_full_pdf')) {
            $update['full_pdf_path'] = null;
            $update['full_pdf_size'] = null;
        }
        if (! $update) {
            return;
        }
        $old = array_intersect_key($issue->getAttributes(), ['cover_path' => 1, 'full_pdf_path' => 1]);
        $issue->forceFill($update)->save();
        foreach (['cover_path', 'full_pdf_path'] as $col) {
            if (array_key_exists($col, $update) && ! empty($old[$col]) && $old[$col] !== $update[$col]) {
                $this->deleteStored($old[$col]);
            }
        }
    }

    /** Ne supprime que les fichiers que l'éditeur a lui-même déposés (chemins relatifs du disque public). */
    private function deleteStored(?string $path): void
    {
        if ($path && str_starts_with($path, 'issues/') && ! str_contains($path, '..')) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Sommaire : rattachement éventuel d'un article, puis ordre (champ numérique ou flèches). @return string|null message d'erreur */
    private function syncSummary(IssueEditorRequest $request, Issue $issue): ?string
    {
        $error = null;
        if ($request->filled('attach_article_id')) {
            $candidate = Article::find($request->integer('attach_article_id'));
            if ($candidate && $candidate->status === 'PUBLISHED' && (int) $candidate->issue_id !== $issue->id) {
                $error = 'Un article déjà publié dans un autre numéro ne peut pas être déplacé ici.';
            } elseif ($candidate && (int) $candidate->issue_id !== $issue->id) {
                $candidate->update(['issue_id' => $issue->id, 'order_in_issue' => (int) Article::where('issue_id', $issue->id)->max('order_in_issue') + 1]);
            }
        }

        $articles = $this->sortedArticles($issue)->all();
        $given = (array) $request->input('order', []);
        usort($articles, function ($a, $b) use ($given) {
            $ka = isset($given[$a->id]) && $given[$a->id] !== '' ? (int) $given[$a->id] : ($a->order_in_issue ?: PHP_INT_MAX);
            $kb = isset($given[$b->id]) && $given[$b->id] !== '' ? (int) $given[$b->id] : ($b->order_in_issue ?: PHP_INT_MAX);

            return [$ka, $a->id] <=> [$kb, $b->id];
        });

        if (preg_match('/^(\d+):(up|down)$/', (string) $request->input('move'), $m)) {
            $pos = collect($articles)->search(fn ($a) => $a->id === (int) $m[1]);
            $target = $m[2] === 'up' ? $pos - 1 : $pos + 1;
            if ($pos !== false && isset($articles[$target])) {
                [$articles[$pos], $articles[$target]] = [$articles[$target], $articles[$pos]];
            }
        }

        foreach ($articles as $i => $article) {
            if ((int) $article->order_in_issue !== $i + 1) {
                $article->forceFill(['order_in_issue' => $i + 1])->save();
            }
        }

        return $error;
    }
}
