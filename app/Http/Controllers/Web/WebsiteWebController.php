<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Event;
use App\Models\Issue;
use App\Models\News;
use App\Services\IssueCatalog;
use App\Support\Design;
use Illuminate\Support\Facades\Route;

class WebsiteWebController extends Controller
{
    public function home()
    {
        if (Design::enabled()) {
            return $this->homeV2();
        }

        try {
            $lastArticle = Article::orderBy('publication_date', 'desc')->where('status', '=', 'PUBLISHED')->where('state', '=', 'VALID')->first();

            $latestIssues = Issue::with(['articles' => function ($query) {
                $query->orderBy('publication_date', 'desc')->where('status', '=', 'PUBLISHED')->where('state', '=', 'VALID');
            }])
            ->whereHas('articles', function ($query) {
                $query->where('status', '=', 'PUBLISHED')->where('state', '=', 'VALID');
            })
            ->orderBy('publication_date', 'desc')
            ->take(6)
            ->get();

            $threeLatest = Article::orderBy('publication_date', 'desc')->where('status', '=', 'PUBLISHED')->where('state', '=', 'VALID')->take(7)->get();
            $latestArticles = Article::orderBy('publication_date', 'desc')->where('status', '=', 'PUBLISHED')->where('state', '=', 'VALID')->take(25)->get()->chunk(6);

            return view(tg_view('pages.web.home.index'), compact('lastArticle', 'latestIssues', 'threeLatest', 'latestArticles'));
        } catch (\Throwable $th) {
            // dd($th->getMessage());

            return response()->view(tg_view('errors.404'), [], 404);
        }
    }

    /** Accueil du design v2 (cahier des charges §4) : chaque bloc disparaît s'il est vide. */
    private function homeV2()
    {
        $currentIssue = app(IssueCatalog::class)->latestPublished();

        $recentArticles = $currentIssue
            ? Article::published()->where('issue_id', $currentIssue->id)->with('articleUsers.user')
                ->orderByRaw('order_in_issue IS NULL')->orderBy('order_in_issue')->orderByDesc('publication_date')->take(5)->get()
            : collect();

        $issuesByYear = Issue::isPublished()->with('volume')->orderByDesc('publication_date')->orderByDesc('id')->take(8)->get();

        $news = Route::has('v2.news.index')
            ? News::published()->orderByDesc('published_at')->orderByDesc('id')->take(3)->get()
            : collect();

        $events = Route::has('v2.events.index')
            ? Event::upcoming()->orderBy('starts_at')->take(2)->get()
            : collect();

        return view('v2.pages.web.home.index', compact('currentIssue', 'recentArticles', 'issuesByYear', 'news', 'events'));
    }

    public function aboutUs()
    {
        try {
            return view(tg_view('pages.web.about.index'));
        } catch (\Throwable $th) {
            // dd($th->getMessage());

            return response()->view(tg_view('errors.404'), [], 404);
        }
    }
}
