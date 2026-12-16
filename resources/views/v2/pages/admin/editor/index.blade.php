@extends('v2.pages.admin.base')
@section('title', 'Éditeur d\'article - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/editor.css') }}">
@endsection
@section('admin-content')
    <h1>Articles</h1>
    @include('v2.pages.admin.editor._nav')
    <p class="tg-ad-lead">Créez ou modifiez un article, ses auteurs, son PDF et son rattachement à un numéro.</p>

    <div class="tg-ad-toolbar">
        <form method="get" action="{{ route('admin.editor.index') }}" role="search">
            <input type="hidden" name="statut" value="{{ $filter }}">
            <div class="tg-field">
                <label class="tg-label" for="ed-q">Rechercher un titre</label>
                <input class="tg-input" type="search" id="ed-q" name="q" value="{{ $q }}">
            </div>
            <button type="submit" class="tg-btn tg-btn-outline">Rechercher</button>
        </form>
        <a class="tg-btn tg-btn-primary" href="{{ route('admin.editor.create') }}">Nouvel article</a>
    </div>

    <ul class="tg-ed-tabs" aria-label="Filtrer par statut">
        @foreach ($filters as $key => [$label])
            <li><a href="{{ route('admin.editor.index', ['statut' => $key, 'q' => $q ?: null]) }}" @if ($filter === $key) aria-current="page" @endif>{{ $label }} ({{ $counts[$key] }})</a></li>
        @endforeach
    </ul>

    @if ($articles->isEmpty())
        <p class="tg-ad-empty">Aucun article.</p>
    @else
        <div class="tg-ad-tablewrap">
        <table class="tg-ed-table">
            <caption class="tg-sr-only" style="position:absolute;left:-9999px">Articles</caption>
            <thead><tr><th scope="col">Titre</th><th scope="col">Numéro</th><th scope="col">Statut</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            @foreach ($articles as $article)
                <tr>
                    <td>{{ $article->title ?: 'Sans titre' }}</td>
                    <td>{{ $article->issue?->title }}@if ($article->issue?->volume) <small>({{ $article->issue->volume->title }})</small>@endif</td>
                    <td><span class="tg-ed-badge {{ $article->isPublished() ? 'is-ok' : '' }}">{{ $article->status === 'PUBLISHED' ? 'Publié' : ($article->status === 'DRAFT' ? 'Brouillon' : ($article->status === 'IN_REVIEW' ? 'En relecture' : ($article->status === 'ARCHIVED' ? 'Archivé' : $article->status))) }}</span></td>
                    <td>
                        <a href="{{ route('admin.editor.edit', $article) }}">Modifier</a> ·
                        <a href="{{ route('admin.editor.preview', $article) }}">Aperçu</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
</div>
        {{ $articles->links() }}
    @endif
@endsection
