<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Call;

/** Refonte A (#47) : appels à contributions publics (publiés ou clos). */
class CallWebController extends Controller
{
    public function index()
    {
        $open = Call::open()->orderByRaw('deadline is null')->orderBy('deadline')->get();
        $closed = Call::closed()->orderByDesc('deadline')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('v2.pages.web.calls.index', compact('open', 'closed'));
    }

    public function show(string $slug)
    {
        $call = Call::whereIn('status', [Call::STATUS_PUBLISHED, Call::STATUS_CLOSED])
            ->where('slug', $slug)->with('issue')->firstOrFail();

        return view('v2.pages.web.calls.show', compact('call'));
    }
}
