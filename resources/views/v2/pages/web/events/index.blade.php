@extends('v2.base')
@section('title', __('Événements') . ' | Tɩ́ɩ́ŋá')
@section('description', __('Colloques, séminaires, journées d\'étude et conférences de la revue Tɩ́ɩ́ŋá et du laboratoire LaLD.'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/events.css') }}">
@endsection

@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Agenda scientifique'),
        'heading' => __('Événements'),
        'crumbs' => [
            ['label' => __('Accueil'), 'url' => route('home')],
            ['label' => __('Événements')],
        ],
    ])
@endsection

@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap ev-wrap">
        <nav class="ev-tabs" aria-label="@lang('Période des événements')">
            <a href="{{ route('v2.events.index') }}" @if ($tab === 'a-venir') aria-current="page" @endif>@lang('À venir') <span class="ev-count">{{ $upcomingCount }}</span></a>
            <a href="{{ route('v2.events.index', ['tab' => 'passes']) }}" @if ($tab === 'passes') aria-current="page" @endif>@lang('Passés') <span class="ev-count">{{ $pastCount }}</span></a>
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
                                <span class="ev-month">{{ rtrim($event->starts_at->copy()->locale(app()->getLocale())->translatedFormat('M Y'), '.') }}</span>
                            </div>
                            <div class="ev-body">
                                @if ($event->type || $past)
                                    <span class="ev-type">{{ $past ? __('Passé') . ($event->type ? ' · ' : '') : '' }}{{ $event->type }}</span>
                                @endif
                                <h2 class="ev-title">{{ $event->title }}</h2>
                                <p class="ev-meta">{{ collect([$event->location, \App\Support\EventPresenter::dateRange($event)])->filter()->implode(' · ') }}</p>
                                @if ($names->isNotEmpty())
                                    <p class="ev-speakers">{{ __('Intervenants : :names', ['names' => $names->take(3)->implode(', ')]) }}@if ($more > 0) {{ trans_choice('et :count autre|et :count autres', $more) }}@endif.</p>
                                @endif
                                <span class="ev-more">@lang('Voir le détail de l\'événement')</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            {{ $events->links('v2.partials.pagination') }}
        @endif
    </div>
@endsection
