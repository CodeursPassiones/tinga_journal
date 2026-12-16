@extends('v2.base')
@section('title', 'Appels à contributions | Tɩ́ɩ́ŋá')
@section('description', 'Appels à contributions de la revue Tɩ́ɩ́ŋá : appels ouverts et appels clos.')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Actualités',
        'heading' => 'Appels à contributions',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Actualités', 'url' => route('v2.news.index')], ['label' => 'Appels à contributions']],
    ])
@endsection
@section('web-content')
    <div class="tg-news-col">
        <h2 class="tg-news-sec">Appels ouverts</h2>
        @if ($open->isEmpty())
            <p class="tg-news-empty">Aucun appel ouvert pour le moment.</p>
        @else
            <ul class="tg-news-list">
                @foreach ($open as $call)
                    @include('v2.pages.web.calls.card', ['call' => $call])
                @endforeach
            </ul>
        @endif

        <h2 class="tg-news-sec">Appels clos</h2>
        @if ($closed->isEmpty())
            <p class="tg-news-empty">Aucun appel clos.</p>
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
