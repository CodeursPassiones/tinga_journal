@extends('v2.pages.admin.base')
@section('title', 'Aperçu - ' . $article->title)
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/editor.css') }}">
@endsection
@section('admin-content')
    <div class="tg-ed-banner" role="status">
        <strong>Aperçu réservé à la rédaction.</strong>
        Statut : {{ $article->status }} / {{ $article->state }}@unless ($article->isPublished()) (non visible du public)@endunless.
        <a href="{{ route('admin.editor.edit', $article) }}">Retour à l'éditeur</a>
    </div>
    <article class="tg-ed-card">
        <p>{{ $article->discipline?->name }}@if ($article->language) · {{ config('tinga.article_languages.'.$article->language, $article->language) }}@endif</p>
        <h1>{{ $article->title }}</h1>
        @if ($article->title_en)<p><em>{{ $article->title_en }}</em></p>@endif
        <ul>
            @foreach ($authors as $au)
                <li>{{ $au->user?->fullName() }}@if ($au->affiliation) ({{ $au->affiliation }})@endif
                    @if ($au->user?->orcid) · ORCID {{ $au->user->orcid }}@endif</li>
            @endforeach
        </ul>
        @if ($article->abstract)<h2>Résumé</h2><p>{{ $article->abstract }}</p>@endif
        @if ($article->en_abstract)<h2>Abstract</h2><p>{{ $article->en_abstract }}</p>@endif
        @if ($article->keywords)<p><strong>Mots-clés :</strong> {{ $article->keywords }}</p>@endif
        @if ($article->body)<h2>Texte</h2><div class="tg-ed-body">{{ \App\Support\Markdown::render($article->body) }}</div>@endif
        @if ($article->references)<h2>Références</h2><p style="white-space:pre-line">{{ $article->references }}</p>@endif
        <dl>
            <dt>Numéro</dt><dd>{{ $article->issue?->title }}</dd>
            @if ($article->pages)<dt>Pages</dt><dd>{{ $article->pages }}</dd>@endif
            @if ($article->received_at)<dt>Reçu le</dt><dd>{{ $article->received_at->format('d/m/Y') }}</dd>@endif
            @if ($article->accepted_at)<dt>Accepté le</dt><dd>{{ $article->accepted_at->format('d/m/Y') }}</dd>@endif
            @if ($article->doi)<dt>DOI</dt><dd>{{ $article->doi }}</dd>@endif
        </dl>
        @if ($pdf)<p>PDF : {{ $pdf->name }} (téléchargeable par le public une fois l'article publié)</p>@endif
    </article>
@endsection
