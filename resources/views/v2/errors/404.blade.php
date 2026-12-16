@extends('v2.base')
@section('title', __('Page introuvable') . ' | Tɩ́ɩ́ŋá')
@section('robots', 'noindex,nofollow')
@section('web-content')
    <div class="tg-error-page">
        <span class="tg-error-code" aria-hidden="true">404</span>
        <h1>@lang('Ressource introuvable')</h1>
        <p class="tg-muted">@lang('La page recherchée est introuvable.')</p>
        <p>
            <x-tg.button :href="route('home')">@lang('Retour à l\'accueil')</x-tg.button>
        </p>
        <p><a href="{{ route('web.articles.list') }}">@lang('Parcourir les articles')</a></p>
    </div>
@endsection
