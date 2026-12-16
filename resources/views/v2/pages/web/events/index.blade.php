@extends('v2.base')
@section('title', 'Événements | Tɩ́ɩ́ŋá')
@section('description', 'Colloques, séminaires, journées d\'étude et conférences de la revue Tɩ́ɩ́ŋá et du laboratoire LaLD.')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/events.css') }}">
@endsection

@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Agenda scientifique',
        'heading' => 'Événements',
        'crumbs' => [
            ['label' => 'Accueil', 'url' => route('home')],
            ['label' => 'Événements'],
        ],
    ])
@endsection

@section('web-content')
    <div class="tg-wrap ev-wrap">
        <nav class="ev-tabs" aria-label="Période des événements">
            <a href="{{ route('v2.events.index') }}" @if ($tab === 'a-venir') aria-current="page" @endif>À venir <span class="ev-count">{{ $upcomingCount }}</span></a>
            <a href="{{ route('v2.events.index', ['tab' => 'passes']) }}" @if ($tab === 'passes') aria-current="page" @endif>Passés <span class="ev-count">{{ $pastCount }}</span></a>
        </nav>

        @if ($events->isEmpty())
            <p class="tg-empty">{{ $tab === 'passes' ? 'Aucun événement passé.' : 'Aucun événement à venir pour le moment.' }}</p>
        @else
            <ul class="ev-cards tg-plain">
                @foreach ($events as $event)
                    @php
                        $past = ! $event->isUpcoming();
                        $names = $event->speakers->pluck('name');
                        $more = $names->count() - 3;
                    @endphp
                    <li>
                        <a class="ev-card {{ $past ? 'is-past' : '' }}" href="{{ route('v2.events.show', $event->slug) }}">
                            <div class="ev-date">
                                <span class="ev-day">{{ $event->starts_at->format('d') }}</span>
                                <span class="ev-month">{{ rtrim($event->starts_at->copy()->locale('fr')->translatedFormat('M Y'), '.') }}</span>
                            </div>
                            <div class="ev-body">
                                @if ($event->type || $past)
                                    <span class="ev-type">{{ $past ? 'Passé' . ($event->type ? ' · ' : '') : '' }}{{ $event->type }}</span>
                                @endif
                                <h2 class="ev-title">{{ $event->title }}</h2>
                                <p class="ev-meta">{{ collect([$event->location, \App\Support\EventPresenter::dateRange($event)])->filter()->implode(' · ') }}</p>
                                @if ($names->isNotEmpty())
                                    <p class="ev-speakers">Intervenants : {{ $names->take(3)->implode(', ') }}@if ($more > 0) et {{ $more }} {{ $more > 1 ? 'autres' : 'autre' }}@endif.</p>
                                @endif
                                <span class="ev-more">Voir le détail de l'événement</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            {{ $events->links('v2.partials.pagination') }}
        @endif
    </div>
@endsection
