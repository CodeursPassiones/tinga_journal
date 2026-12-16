{{-- Accueil : 2 prochains événements. Variable : $events (collection d'Event à venir). Bloc absent si vide. --}}
@if (! empty($events) && $events->isNotEmpty() && Route::has('v2.events.show'))
    <h2 class="tg-sec" style="margin-top: 34px">@lang('Événements à venir')</h2>
    <ul class="tg-arts">
        @foreach ($events as $event)
            <li class="tg-arts-noimg">
                <div>
                    <h3 class="tg-art-title"><a href="{{ route('v2.events.show', $event->slug) }}">{{ $event->title }}</a></h3>
                    <p class="tg-art-meta">{{ collect([\App\Support\EventPresenter::dateRange($event), $event->location])->filter()->implode(' · ') }}</p>
                </div>
            </li>
        @endforeach
    </ul>
    @if (Route::has('v2.events.index'))<a class="tg-more" href="{{ route('v2.events.index') }}">@lang('Tous les événements')</a>@endif
@endif
