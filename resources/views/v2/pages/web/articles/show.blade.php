@extends(tg_layout('base'))
@section('title', $article->title . ' | Tɩ́ɩ́ŋá')
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($article->abstract ?? $article->title)))), 160))
@section('keywords', $article->keywords ?: 'tinga, revue tinga, "la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')
@section('og_type', 'article')
@section('og_image', $article->image_path ? asset($article->image_path) : asset('assets/images/logo.png'))
@push('head')
    @php
        $authors = $article->articleUsers->map(fn ($a) => trim($a->user->lastname . ', ' . $a->user->firstname))->filter()->values();
        $pubDate = $article->publication_date;
        $pdf = $article->files->first(fn ($f) => str_ends_with(strtolower($f->path ?? ''), '.pdf'));
        $abstractText = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($article->abstract ?? ''))));
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'ScholarlyArticle',
            'headline' => $article->title,
            'name' => $article->title,
            'url' => route('web.articles.show', $article->id),
            'inLanguage' => 'fr',
            'abstract' => $abstractText ?: null,
            'keywords' => $article->keywords ?: null,
            'datePublished' => $pubDate?->toIso8601String(),
            'image' => $article->image_path ? asset($article->image_path) : null,
            'author' => $authors->map(fn ($n) => ['@type' => 'Person', 'name' => $n])->all(),
            'isPartOf' => [
                '@type' => 'PublicationIssue',
                'name' => $article->issue->title,
                'isPartOf' => [
                    '@type' => 'PublicationVolume',
                    'name' => $article->issue->volume->title,
                    'isPartOf' => ['@type' => 'Periodical', 'name' => 'Tɩ́ɩ́ŋá'],
                ],
            ],
            'identifier' => $article->doi ? 'https://doi.org/' . $article->doi : null,
        ];
        $ld = array_filter($ld, fn ($v) => $v !== null && $v !== []);
    @endphp
    {{-- Google Scholar (Highwire Press tags) --}}
    <meta name="citation_title" content="{{ $article->title }}">
    @foreach ($authors as $name)
        <meta name="citation_author" content="{{ $name }}">
    @endforeach
    @if ($pubDate)
        <meta name="citation_publication_date" content="{{ $pubDate->format('Y/m/d') }}">
    @endif
    <meta name="citation_journal_title" content="Tɩ́ɩ́ŋá">
    <meta name="citation_volume" content="{{ $article->issue->volume->title }}">
    <meta name="citation_issue" content="{{ $article->issue->title }}">
    <meta name="citation_language" content="fr">
    <meta name="citation_abstract_html_url" content="{{ route('web.articles.show', $article->id) }}">
    @if ($pdf)
        <meta name="citation_pdf_url" content="{{ asset($pdf->path) }}">
    @endif
    @if ($article->doi)
        <meta name="citation_doi" content="{{ $article->doi }}">
    @endif
    @if ($article->keywords)
        <meta name="citation_keywords" content="{{ $article->keywords }}">
    @endif
    <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Numéro : ' . $article->issue->title . ' · Volume ' . $article->issue->volume->title . ' (' . $article->issue->volume->year . ')',
        'heading' => $article->title,
        'crumbs' => [
            ['label' => 'Accueil', 'url' => route('home')],
            ['label' => 'Articles', 'url' => route('web.articles.list')],
            ['label' => 'Article'],
        ],
    ])
@endsection

@section('web-content')
    @php
        $tgFiles = $article->files;
        $tgMainFile = $tgFiles->first(fn ($f) => str_ends_with(strtolower($f->path ?? ''), '.pdf')) ?? $tgFiles->first();
        $tgKeywords = collect(preg_split('/\s*[,;]\s*/u', (string) $article->keywords))->filter()->values();
        $tgDate = \Carbon\Carbon::parse($article->publication_date)->locale('fr');
    @endphp
    <article class="tg-article">
        <div class="tg-article-meta">
            @if ($article->discipline)
                <x-tg.badge>{{ $article->discipline->name }}</x-tg.badge>
            @endif
            <span>Publié le {{ $tgDate->isoFormat('D MMMM YYYY') }} à {{ $tgDate->isoFormat('HH:mm') }}</span>
            <span>Matricule : {{ $article->matricule }}</span>
            @auth
                @if ($article->status === 'PUBLISHED')
                    <a class="tg-hidebtn" href="{{ route('admin.articles.hide', $article->id) }}">Cacher</a>
                @endif
            @endauth
        </div>

        @if ($article->articleUsers->isNotEmpty())
            <div class="tg-authors">
                @foreach ($article->articleUsers as $author)
                    <div class="tg-author">
                        <strong>{{ $author->user->firstname . ' ' . $author->user->lastname }}</strong>
                        {{ $author->user->email }}
                    </div>
                @endforeach
            </div>
        @endif

        <div class="tg-layout-side">
            <div>
                <div class="tg-block">
                    <h2>Résumé</h2>
                    <div class="tg-rich">{!! $article->abstract !!}</div>
                </div>

                @if ($article->en_abstract)
                    <div class="tg-block tg-block-en">
                        <h2>Abstract</h2>
                        <div class="tg-rich">{!! $article->en_abstract !!}</div>
                    </div>
                @endif

                @if ($tgKeywords->isNotEmpty())
                    <div class="tg-block">
                        <h2>Mots-clés</h2>
                        <div class="tg-chips">
                            @foreach ($tgKeywords as $keyword)
                                <span class="tg-tag">{{ $keyword }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($article->citation)
                    <div class="tg-cite">
                        <h2>Comment citer l'article</h2>
                        <div class="tg-rich">{!! $article->citation !!}</div>
                    </div>
                @endif

                @if ($article->references)
                    <div class="tg-block">
                        <h2>Références</h2>
                        <div class="tg-rich">{!! $article->references !!}</div>
                    </div>
                @endif

                @if ($article->prefix)
                    <p><strong>Préfixe : </strong>{{ $article->prefix }}</p>
                @endif
                @if ($article->comment)
                    <div class="tg-block">
                        <h2>Commentaires</h2>
                        <div class="tg-rich">{!! $article->comment !!}</div>
                    </div>
                @endif
            </div>

            <aside>
                <div class="tg-box">
                    <img src="{{ asset($article->image_path) }}" alt="Image de l'article" class="tg-box-img">
                    @if ($tgMainFile)
                        <a class="tg-btn tg-btn-primary" href="{{ route('web.files.download', $tgMainFile->id) }}">Télécharger le fichier</a>
                    @endif
                    <dl>
                        <dt>Volume</dt>
                        <dd>{{ $article->issue->volume->title }} ({{ $article->issue->volume->year }})</dd>
                        <dt>Numéro</dt>
                        <dd>{{ $article->issue->title }}
                            ({{ \Carbon\Carbon::parse($article->issue->publication_date)->locale('fr')->isoFormat('D MMMM YYYY') }})</dd>
                        @if ($article->doi)
                            <dt>DOI</dt>
                            <dd><a href="https://doi.org/{{ $article->doi }}" target="_blank" rel="noopener">{{ $article->doi }}</a></dd>
                        @endif
                    </dl>
                </div>

                @if ($tgFiles->isNotEmpty())
                    <div class="tg-box">
                        <h2>Fichier(s) associé(s)</h2>
                        <ul>
                            @foreach ($tgFiles as $file)
                                <li><a href="{{ route('web.files.download', $file->id) }}">{{ $file->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="tg-box">
                    <h2>Articles similaires</h2>
                    @if ($similors->isEmpty())
                        <p class="tg-muted" style="margin:0">Aucun article similaire trouvé.</p>
                    @else
                        <ul>
                            @foreach ($similors as $simArticle)
                                <li>
                                    <a href="{{ route('web.articles.show', $simArticle->id) }}">{{ $simArticle->title }}</a>
                                    <div class="tg-art-meta" style="margin:2px 0 0">
                                        @formatDateOnly($simArticle->publication_date)
                                        @if ($simArticle->articleUsers->isNotEmpty())
                                            · {{ $simArticle->articleUsers->map(fn ($a) => $a->user->lastname)->implode(', ') }}
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </aside>
        </div>
    </article>
@endsection
