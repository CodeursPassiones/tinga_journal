@extends('v2.base')
@section('title', __('Problème serveur') . ' | Tɩ́ɩ́ŋá')
@section('robots', 'noindex,nofollow')
@section('web-content')
    <div class="tg-error-page">
        <span class="tg-error-code" aria-hidden="true">500</span>
        <h1>@lang('Problème serveur')</h1>
        <p class="tg-muted">@lang('Un problème est survenu. Veuillez contacter le support pour plus d\'assistance.')</p>
        <p>
            <x-tg.button :href="route('home')">@lang('Retour à l\'accueil')</x-tg.button>
        </p>
        <p><a href="{{ route('web.articles.list') }}">@lang('Parcourir les articles')</a></p>
    </div>
@endsection
