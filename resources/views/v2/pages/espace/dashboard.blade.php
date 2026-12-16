@extends('v2.espace')
@section('title', __('Mon espace') . ' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    <h1>{{ __('Bonjour :name', ['name' => auth()->user()->firstname]) }}</h1>
    <p class="tg-ad-lead">@lang('Votre espace éditorial.')</p>

    @forelse ($panels as $key => $panel)
        <section aria-labelledby="panel-{{ $loop->index }}">
            <h2 id="panel-{{ $loop->index }}">{{ __($panel['title']) }}</h2>
            <ul class="tg-ad-tiles">
                @foreach ($panel['tiles'] as $tile)
                    <li><b>{{ $tile['value'] }}</b><span>{{ __($tile['label']) }}</span></li>
                @endforeach
            </ul>
            @if ($key === 'staff' && $staff)
                @include('v2.pages.espace.dashboard-staff')
            @endif
            @if ($key === 'reviewer' && $reviewer)
                @include('v2.pages.espace.dashboard-reviewer')
            @endif
            @if ($key === 'author')
                @include('v2.pages.espace.submissions.dashboard-block')
            @endif
        </section>
    @empty
        <p class="tg-ad-empty">@lang('Aucun rôle ne vous est attribué pour le moment. Contactez la rédaction.')</p>
    @endforelse
@endsection
