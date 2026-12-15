@extends('v2.espace')
@section('title', 'Mon espace - Tɩ́ɩ́ŋá')
@section('web-content')
    <h1>Bonjour {{ auth()->user()->firstname }}</h1>
    <p class="tg-ad-lead">Votre espace éditorial.</p>

    @forelse ($panels as $panel)
        <section aria-labelledby="panel-{{ $loop->index }}">
            <h2 id="panel-{{ $loop->index }}">{{ $panel['title'] }}</h2>
            <ul class="tg-ad-tiles">
                @foreach ($panel['tiles'] as $tile)
                    <li><b>{{ $tile['value'] }}</b><span>{{ $tile['label'] }}</span></li>
                @endforeach
            </ul>
        </section>
    @empty
        <p class="tg-ad-empty">Aucun rôle ne vous est attribué pour le moment. Contactez la rédaction.</p>
    @endforelse
@endsection
