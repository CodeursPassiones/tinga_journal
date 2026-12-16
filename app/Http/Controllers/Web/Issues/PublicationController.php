<?php

namespace App\Http\Controllers\Web\Issues;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Issue;
use App\Services\IssueCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Lot D : liste des numéros publiés et page d'un numéro (design v2). */
class PublicationController extends Controller
{
    public function index(Request $request, IssueCatalog $catalog)
    {
        $filters = $catalog->filters($request);

        return view('v2.pages.web.issues-v2.index', [
            'issues' => $catalog->paginate($filters),
            'filters' => $filters,
            'filtered' => $catalog->isFiltered($filters),
            'typeCounts' => $catalog->typeCounts($filters),
            'languages' => $catalog->languageOptions(),
            'years' => $catalog->yearOptions(),
            'sorts' => IssueCatalog::SORTS,
        ]);
    }

    public function show(int $issue)
    {
        $issue = Issue::query()->isPublished()->with('volume')->findOrFail($issue);

        $articles = Article::published()->where('issue_id', $issue->id)
            ->with(['discipline', 'files', 'articleUsers.user'])->get()
            ->sortBy(fn ($a) => [$a->order_in_issue ?: PHP_INT_MAX, Str::lower(Str::ascii((string) $a->title)), $a->id])
            ->values();

        return $this->render($issue, $articles);
    }

    /**
     * Rendu de la page d'un numéro. `$preview` (lot I, aperçu de la rédaction) : numéro et articles
     * non publiés, liens vers l'éditeur plutôt que vers les pages publiques.
     */
    public function render(Issue $issue, $articles, bool $preview = false)
    {
        $articles = $articles->sortBy(fn ($a) => [$a->order_in_issue ?: PHP_INT_MAX, Str::lower(Str::ascii((string) $a->title)), $a->id])->values();

        $n = 0;
        $toc = $articles->map(function ($a) use (&$n, $preview) {
            $n++;
            $a->setAttribute('toc_number', $a->order_in_issue ?: $n);
            $a->setAttribute('toc_pdf', $preview ? null : $a->files->first(fn ($f) => str_ends_with(strtolower($f->path ?? ''), '.pdf')));

            return $a;
        })->groupBy(fn ($a) => $a->discipline?->name ?? 'Sans discipline');

        return view('v2.pages.web.issues-v2.show', [
            'issue' => $issue,
            'groups' => $toc,
            'articleCount' => $articles->count(),
            'preview' => $preview,
        ]);
    }
}
