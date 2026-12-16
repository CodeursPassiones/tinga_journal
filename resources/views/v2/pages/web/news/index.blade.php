@extends('v2.base')
@section('title', 'Actualités | Tɩ́ɩ́ŋá')
@section('description', 'Les actualités de la revue Tɩ́ɩ́ŋá : parutions, appels, informations institutionnelles et événements.')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
    <link rel="alternate" type="application/rss+xml" title="Tɩ́ɩ́ŋá : actualités" href="{{ route('v2.news.rss') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Le fil',
        'heading' => 'Actualités',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Actualités']],
    ])
@endsection
@section('web-content')
    <div class="tg-news-col">
        <ul class="tg-news-filters" aria-label="Filtrer par catégorie">
            <li><a href="{{ route('v2.news.index') }}" aria-current="{{ $category ? 'false' : 'true' }}">Toutes</a></li>
            @foreach (\App\Models\News::CATEGORIES as $code => $label)
                <li><a href="{{ route('v2.news.index', ['categorie' => $code]) }}" aria-current="{{ $category === $code ? 'true' : 'false' }}">{{ $label }}</a></li>
            @endforeach
        </ul>

        @if ($news->isEmpty())
            <p class="tg-news-empty">Aucune actualité{{ $category ? ' dans cette catégorie' : '' }} pour le moment.</p>
        @else
            <ul class="tg-news-list">
                @foreach ($news as $item)
                    @php($date = $item->published_at ?? $item->created_at)
                    <li>
                        <a class="tg-news-card" href="{{ route('v2.news.show', $item->slug) }}">
                            <div class="tg-news-date" aria-hidden="true"><b>{{ $date->format('d') }}</b><span>{{ $date->translatedFormat('M') }}</span></div>
                            <div class="tg-news-body">
                                <span class="tg-tag tg-tag-{{ $item->category }}">{{ $item->categoryLabel() }}</span>
                                <h2>{{ $item->title }}</h2>
                                <p>{{ $item->excerpt }}</p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
            {{ $news->links('v2.partials.pagination') }}
        @endif

        <p style="margin-top:24px"><a href="{{ route('v2.news.rss') }}">Flux RSS des actualités</a>
            @if (Route::has('v2.calls.index')) · <a href="{{ route('v2.calls.index') }}">Appels à contributions</a> @endif</p>
    </div>
@endsection
