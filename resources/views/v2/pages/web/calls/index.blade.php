@extends('v2.base')
@section('title', __('Appels à contributions') . ' | Tɩ́ɩ́ŋá')
@section('description', __('Appels à contributions de la revue Tɩ́ɩ́ŋá : appels ouverts et appels clos.'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Actualités'),
        'heading' => __('Appels à contributions'),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Actualités'), 'url' => route('v2.news.index')], ['label' => __('Appels à contributions')]],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-news-col">
        <h2 class="tg-news-sec">@lang('Appels ouverts')</h2>
        @if ($open->isEmpty())
            <p class="tg-news-empty">@lang('Aucun appel ouvert pour le moment.')</p>
        @else
            <ul class="tg-news-list">
                @foreach ($open as $call)
                    @include('v2.pages.web.calls.card', ['call' => $call])
                @endforeach
            </ul>
        @endif

        <h2 class="tg-news-sec">@lang('Appels clos')</h2>
        @if ($closed->isEmpty())
            <p class="tg-news-empty">@lang('Aucun appel clos.')</p>
        @else
            <ul class="tg-news-list">
                @foreach ($closed as $call)
                    @include('v2.pages.web.calls.card', ['call' => $call])
                @endforeach
            </ul>
            {{ $closed->links('v2.partials.pagination') }}
        @endif
    </div>
@endsection
