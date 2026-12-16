{{-- Encadré « Appel à contributions » de l'accueil. Variable facultative : $call (sinon, l'appel ouvert à la date limite la plus proche). --}}
@php
    $call = $call ?? \App\Models\Call::open()->orderByRaw('deadline is null')->orderBy('deadline')->first();
@endphp
@if ($call)
    @once
        <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
    @endonce
    <div class="tg-home-call">
        <span class="tg-eyebrow">@lang('Appel à contributions')</span>
        <h2>{{ $call->title }}</h2>
        @if ($call->deadline)
            <p>Propositions jusqu'au {{ $call->deadline->translatedFormat('j F Y') }}</p>
        @endif
        <a href="{{ route('v2.calls.show', $call->slug) }}">@lang('Lire l\'appel et soumettre')</a>
    </div>
@endif
