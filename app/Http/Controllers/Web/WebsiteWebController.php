<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Issue;

class WebsiteWebController extends Controller
{
    public function home()
    {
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
