<?php

namespace App\Http\Controllers\Web\Issues;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\ArticleCitation;

/** Lot D : export BibTeX / RIS d'un article publié. */
class ArticleExportController extends Controller
{
    private function article(int $article): Article
    {
        return Article::published()->with(['issue.volume', 'articleUsers.user'])->findOrFail($article);
    }

    public function bibtex(int $article)
    {
        $a = $this->article($article);

        return response(ArticleCitation::bibtex($a), 200, [
            'Content-Type' => 'application/x-bibtex; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tinga-'.$a->id.'.bib"',
        ]);
    }

    public function ris(int $article)
    {
        $a = $this->article($article);

        return response(ArticleCitation::ris($a), 200, [
            'Content-Type' => 'application/x-research-info-systems; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tinga-'.$a->id.'.ris"',
        ]);
    }
}
