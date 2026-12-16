@extends('v2.espace')
@section('title', 'Mon espace - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
@endsection
@section('web-content')
    <h1>Bonjour {{ auth()->user()->firstname }}</h1>
    <p class="tg-ad-lead">Votre espace éditorial.</p>

    @forelse ($panels as $key => $panel)
        <section aria-labelledby="panel-{{ $loop->index }}">
            <h2 id="panel-{{ $loop->index }}">{{ $panel['title'] }}</h2>
            <ul class="tg-ad-tiles">
                @foreach ($panel['tiles'] as $tile)
                    <li><b>{{ $tile['value'] }}</b><span>{{ $tile['label'] }}</span></li>
                @endforeach
            </ul>
            @if ($key === 'author')
                @include('v2.pages.espace.submissions.dashboard-block')
            @endif
        </section>
    @empty
        <p class="tg-ad-empty">Aucun rôle ne vous est attribué pour le moment. Contactez la rédaction.</p>
    @endforelse
@endsection
