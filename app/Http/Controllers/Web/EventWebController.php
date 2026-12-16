<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

class EventWebController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'passes' ? 'passes' : 'a-venir';

        $query = $tab === 'passes'
            ? Event::past()->orderByDesc('starts_at')
            : Event::upcoming()->orderBy('starts_at');

        $events = $query->with('speakers')->paginate(10)->withQueryString();

        return view('v2.pages.web.events.index', [
            'events' => $events,
            'tab' => $tab,
            'upcomingCount' => Event::upcoming()->count(),
            'pastCount' => Event::past()->count(),
        ]);
    }

    public function show(string $slug)
    {
        $event = Event::published()->where('slug', $slug)->with(['speakers', 'attachments'])->firstOrFail();

        return view('v2.pages.web.events.show', compact('event'));
    }
}
