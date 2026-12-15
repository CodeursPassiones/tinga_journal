@extends('v2.base')
@section('title', 'Accès refusé | Tɩ́ɩ́ŋá')
@section('robots', 'noindex,nofollow')
@section('web-content')
    <div class="tg-error-page">
        <span class="tg-error-code" aria-hidden="true">403</span>
        <h1>Accès refusé</h1>
        <p class="tg-muted">Vous n'avez pas l'autorisation d'afficher cette page.</p>
        <p>
            <x-tg.button :href="route('home')">Retour à l'accueil</x-tg.button>
        </p>
        <p><a href="{{ route('web.articles.list') }}">Parcourir les articles</a></p>
    </div>
@endsection
