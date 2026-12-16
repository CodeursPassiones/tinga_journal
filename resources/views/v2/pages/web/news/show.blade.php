@extends('v2.base')
@section('title', $item->title.' | Tɩ́ɩ́ŋá')
@section('description', $item->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($item->body), 160))
@section('og_type', 'article')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
@endsection
@section('banner')
    <div class="tg-crumbs">
        <div class="tg-crumbs-in">
            <x-tg.breadcrumb :items="[['label' => 'Accueil', 'url' => route('home')], ['label' => 'Actualités', 'url' => route('v2.news.index')], ['label' => $item->title]]" />
        </div>
    </div>
@endsection
@section('web-content')
    @php
        $date = $item->published_at ?? $item->created_at;
        $call = $item->call && in_array($item->call->status, [\App\Models\Call::STATUS_PUBLISHED, \App\Models\Call::STATUS_CLOSED], true) ? $item->call : null;
        $issue = $item->issue && ($item->issue->status ?? 'published') === 'published' ? $item->issue : null;
    @endphp
    <article class="tg-news-col tg-news-article">
        <span class="tg-tag tg-tag-{{ $item->category }}">{{ $item->categoryLabel() }}</span>
        <h1>{{ $item->title }}</h1>
        <p class="tg-news-meta">Publié le {{ $date->translatedFormat('j F Y') }} · par {{ $item->author ? trim($item->author->firstname.' '.$item->author->lastname) : 'la rédaction' }}</p>

        @if ($item->image_path)
            <figure class="tg-news-figure">
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="">
                @if ($item->image_credit)
                    <figcaption>Crédit : {{ $item->image_credit }}</figcaption>
                @endif
            </figure>
        @endif

        <div class="tg-md">{{ \App\Support\Markdown::render($item->body) }}</div>

        @if ($call || $issue)
            <div class="tg-news-actions">
                @if ($call)
                    <a class="tg-btn tg-btn-primary" href="{{ route('v2.calls.show', $call->slug) }}">Lire l'appel : {{ $call->title }}</a>
                @endif
                @if ($issue)
                    <a class="tg-btn {{ $call ? 'tg-btn-outline' : 'tg-btn-primary' }}" href="{{ route('web.issues.list', $issue->volume_id) }}">Consulter le numéro : {{ $issue->title }}</a>
                @endif
            </div>
        @endif
        <p style="margin-top:30px"><a href="{{ route('v2.news.index') }}">&larr; Toutes les actualités</a></p>
    </article>
@endsection
