<?php

namespace App\Http\Controllers\Admin\Editor;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleEditorRequest;
use App\Models\Article;
use App\Models\ArticleUser;
use App\Models\Discipline;
use App\Models\File;
use App\Models\Issue;
use App\Models\Submission;
use App\Models\User;
use App\Support\ArticleReadiness;
use App\Support\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Refonte I (#55) : éditeur d'article v2 (admin|manager). Le comportement des écrans v1 `admin/articles` est inchangé. */
class ArticleEditorController extends Controller
{
    /** Filtres d'affichage (clé => [libellé, statut]). */
    public const FILTERS = [
        'all' => ['Tous', null],
        'published' => ['Publiés', 'PUBLISHED'],
        'review' => ['En relecture', 'IN_REVIEW'],
        'draft' => ['Brouillons', 'DRAFT'],
        'archived' => ['Archivés', 'ARCHIVED'],
    ];

    public function index(Request $request)
    {
        $filter = array_key_exists($request->query('statut'), self::FILTERS) ? $request->query('statut') : 'all';
        $q = trim((string) $request->query('q', ''));

        $query = Article::with(['issue.volume', 'discipline'])->orderByDesc('id');
        if ($status = self::FILTERS[$filter][1]) {
            $query->where('status', $status);
        }
        if ($q !== '') {
            $query->insensitiveLike('title', $q);
        }

        $counts = [];
        foreach (self::FILTERS as $key => [, $s]) {
            $counts[$key] = $s ? Article::where('status', $s)->count() : Article::count();
        }

        return view('v2.pages.admin.editor.index', [
            'articles' => $query->paginate(20)->withQueryString(),
            'filter' => $filter,
            'filters' => self::FILTERS,
            'counts' => $counts,
            'q' => $q,
        ]);
    }

    public function create(Request $request)
    {
        $article = new Article(['status' => 'DRAFT', 'state' => 'INVALID', 'issue_id' => $request->integer('issue_id') ?: null, 'language' => 'fr']);

        return $this->form($article);
    }

    public function edit(Article $article)
    {
        return $this->form($article);
    }

    public function store(ArticleEditorRequest $request): RedirectResponse
    {
        $article = DB::transaction(function () use ($request) {
            $article = Article::create($this->attributes($request) + [
                'status' => 'DRAFT', 'state' => 'INVALID', 'user_id' => $request->user()->id,
            ]);
            $this->sync($request, $article);

            return $article;
        });

        return redirect()->route('admin.editor.edit', $article)->with('success', 'Article créé (brouillon).');
    }

    public function update(ArticleEditorRequest $request, Article $article): RedirectResponse
    {
        DB::transaction(function () use ($request, $article) {
            $article->update($this->attributes($request));
            $this->sync($request, $article);
        });

        return redirect()->route('admin.editor.edit', $article)->with('success', 'Article enregistré.');
    }

    /** Aperçu réservé à la rédaction (aucune restriction de statut). */
    public function preview(Article $article)
    {
        $article->load(['issue.volume', 'discipline', 'files', 'articleUsers.user']);

        return view('v2.pages.admin.editor.preview', [
            'article' => $article,
            'authors' => $this->orderedAuthors($article),
            'pdf' => $this->pdfOf($article),
        ]);
    }

    /** Suppression : brouillons seulement, avec confirmation explicite. */
    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Cochez la case de confirmation pour supprimer ce brouillon.']);

        if ($article->status !== 'DRAFT') {
            return redirect()->route('admin.editor.edit', $article)
                ->withErrors(['article' => 'Seul un brouillon peut être supprimé. Un article publié ou en cours de relecture est conservé.']);
        }

        DB::transaction(function () use ($article, $request) {
            foreach (Submission::where('article_id', $article->id)->get() as $submission) {
                $submission->forceFill(['article_id' => null])->save();
                SubmissionWorkflow::log($submission, 'article_deleted', 'L\'article brouillon préparé a été supprimé.', $request->user(), ['article_id' => $article->id]);
            }
            foreach ($article->files as $file) {
                $this->deleteStoredFile($file);
                $file->delete();
            }
            $article->comments()->delete();
            ArticleUser::where('article_id', $article->id)->delete();
            $article->delete();
        });

        return redirect()->route('admin.editor.index')->with('success', 'Brouillon supprimé.');
    }

    // --- Outils -----------------------------------------------------------------------------

    private function form(Article $article)
    {
        $article->load(['articleUsers.user', 'files']);
        $authors = old('authors');
        if ($authors === null) {
            $authors = $this->orderedAuthors($article)->map(fn (ArticleUser $au) => [
                'user_id' => $au->user_id,
                'firstname' => $au->user?->firstname,
                'lastname' => $au->user?->lastname,
                'email' => null,
                'affiliation' => $au->affiliation ?: $au->user?->institution,
                'orcid' => $au->user?->orcid,
                'order' => $au->order,
            ])->all();
        }
        $authors = array_values($authors);

        return view('v2.pages.admin.editor.form', [
            'article' => $article,
            'authors' => $authors,
            'users' => User::orderBy('lastname')->orderBy('firstname')->get(['id', 'firstname', 'lastname', 'email']),
            'issues' => Issue::with('volume')->orderByDesc('id')->get(),
            'disciplines' => Discipline::orderBy('name')->get(),
            'languages' => config('tinga.article_languages', []),
            'pdf' => $this->pdfOf($article),
            'missing' => $article->exists ? ArticleReadiness::missing($article) : [],
        ]);
    }

    private function orderedAuthors(Article $article)
    {
        return $article->articleUsers->where('role', 'author')
            ->sortBy(fn ($au) => [$au->order ?: PHP_INT_MAX, $au->id])->values();
    }

    private function pdfOf(Article $article): ?File
    {
        return $article->files->first(fn ($f) => str_contains(strtolower((string) $f->mime_type), 'pdf') || str_ends_with(strtolower((string) $f->path), '.pdf'));
    }

    private function attributes(ArticleEditorRequest $request): array
    {
        $data = $request->safe()->only([
            'title', 'title_en', 'abstract', 'en_abstract', 'keywords', 'discipline_id', 'language', 'pages',
            'received_at', 'accepted_at', 'references', 'citation', 'body', 'issue_id', 'order_in_issue',
        ]);
        foreach ($data as $k => $v) {
            if ($v === '') {
                $data[$k] = null;
            }
        }
        if (empty($data['order_in_issue'])) {
            $article = $request->route('article');
            $same = $article instanceof Article && (int) $article->issue_id === (int) $data['issue_id'];
            $data['order_in_issue'] = $same && $article->order_in_issue
                ? $article->order_in_issue
                : (int) Article::where('issue_id', $data['issue_id'])->max('order_in_issue') + 1;
        }

        return $data;
    }

    private function sync(ArticleEditorRequest $request, Article $article): void
    {
        $this->syncAuthors($request, $article);
        $this->syncPdf($request, $article);
        ArticleReadiness::syncState($article->refresh());
    }

    /** Auteurs ordonnés : champ « order », puis rang de saisie ; boutons ↑/↓ et « Retirer » sans JavaScript. */
    private function syncAuthors(ArticleEditorRequest $request, Article $article): void
    {
        $rows = [];
        foreach (array_values((array) $request->input('authors', [])) as $i => $row) {
            $hasUser = filled($row['user_id'] ?? null);
            if (! $hasUser && blank($row['firstname'] ?? null) && blank($row['lastname'] ?? null) && blank($row['email'] ?? null)) {
                continue;
            }
            $row['__i'] = $i;
            $row['__sort'] = filled($row['order'] ?? null) ? (int) $row['order'] : $i + 1;
            $rows[] = $row;
        }

        $remove = $request->input('author_remove');
        if ($remove !== null && $remove !== '') {
            $rows = array_values(array_filter($rows, fn ($r) => (string) $r['__i'] !== (string) $remove));
        }
        usort($rows, fn ($a, $b) => [$a['__sort'], $a['__i']] <=> [$b['__sort'], $b['__i']]);

        if (preg_match('/^(\d+):(up|down)$/', (string) $request->input('author_move'), $m)) {
            $pos = collect($rows)->search(fn ($r) => (int) $r['__i'] === (int) $m[1]);
            $target = $m[2] === 'up' ? $pos - 1 : $pos + 1;
            if ($pos !== false && isset($rows[$target])) {
                [$rows[$pos], $rows[$target]] = [$rows[$target], $rows[$pos]];
            }
        }

        $kept = [];
        $order = 1;
        foreach ($rows as $row) {
            $user = $this->resolveUser($row);
            if (isset($kept[$user->id])) {
                continue;
            }
            $kept[$user->id] = true;
            $affiliation = filled($row['affiliation'] ?? null) ? $row['affiliation'] : null;
            $link = ArticleUser::firstOrNew(['article_id' => $article->id, 'user_id' => $user->id, 'role' => 'author']);
            $link->fill(['order' => $order++, 'affiliation' => $affiliation])->save();
        }

        ArticleUser::where('article_id', $article->id)->where('role', 'author')
            ->whereNotIn('user_id', array_keys($kept))->delete();
    }

    /** Compte existant, sinon compte par courriel, sinon nouveau compte « invité » (mot de passe aléatoire inutilisable, aucun courriel). */
    private function resolveUser(array $row): User
    {
        $orcid = filled($row['orcid'] ?? null) ? $row['orcid'] : null;

        if (filled($row['user_id'] ?? null)) {
            $user = User::findOrFail($row['user_id']);
        } else {
            $email = filled($row['email'] ?? null) ? mb_strtolower(trim($row['email'])) : null;
            $user = $email ? User::whereRaw('lower(email) = ?', [$email])->first() : null;
            if (! $user) {
                return User::create([
                    'firstname' => trim($row['firstname']),
                    'lastname' => trim($row['lastname']),
                    'email' => $email,
                    'orcid' => $orcid,
                    'institution' => $row['affiliation'] ?? null,
                    'password' => bin2hex(random_bytes(24)),
                    'status' => User::STATUS_INVITED,
                ]);
            }
        }
        if ($orcid && blank($user->orcid)) {
            $user->forceFill(['orcid' => $orcid])->save();
        }

        return $user;
    }

    /** PDF sur le disque privé (storage/app/articles/pdf) : servi par `web.files.download`, public seulement une fois l'article publié. */
    private function syncPdf(ArticleEditorRequest $request, Article $article): void
    {
        $article->loadMissing('files');
        $current = $this->pdfOf($article);

        if ($request->hasFile('pdf')) {
            $upload = $request->file('pdf');
            $name = Str::slug(pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'article';
            $stored = File::storePrivatePdf($upload, $name.'_'.uniqid().'.pdf');
            File::create([
                'mime_type' => 'application/pdf',
                'path' => $stored['path'],
                'url' => $stored['url'],
                'private_path' => $stored['private_path'],
                'name' => $upload->getClientOriginalName(),
                'description' => '',
                'article_id' => $article->id,
            ]);
            if ($current) {
                $this->deleteStoredFile($current);
                $current->delete();
            }
        } elseif ($request->boolean('remove_pdf') && $current) {
            $this->deleteStoredFile($current);
            $current->delete();
        }
    }

    /** Supprime le fichier physique seulement s'il se trouve dans le dossier géré par l'éditeur. */
    private function deleteStoredFile(File $file): void
    {
        $file->deletePrivateCopy();
        $relative = Str::after((string) $file->path, '/storage/');
        if (str_starts_with((string) $file->path, '/storage/files/articles/') && ! str_contains($relative, '..')) {
            Storage::disk('public')->delete($relative);
        }
    }
}
