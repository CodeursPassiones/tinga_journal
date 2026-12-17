@extends(tg_layout('base'))
@section('title', $article->title . ' | Tɩ́ɩ́ŋá')
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($article->abstract ?? $article->title)))), 160))
@section('keywords', $article->keywords ?: 'tinga, revue tinga, "la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')
@section('og_type', 'article')
@section('og_image', $article->image_path ? asset($article->image_path) : asset('assets/images/logo.png'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/issues.css') }}">
@endsection
@push('head')
    @php
        $authors = $article->articleUsers->map(fn ($a) => trim($a->user->lastname . ', ' . $a->user->firstname))->filter()->values();
        $pubDate = $article->publication_date;
        $pdf = $article->files->first(fn ($f) => str_ends_with(strtolower($f->path ?? ''), '.pdf'));
        $tgLang = $article->language ?: 'fr';
        $abstractText = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($article->abstract ?? ''))));
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'ScholarlyArticle',
            'headline' => $article->title,
            'name' => $article->title,
            'url' => route('web.articles.show', $article->id),
            'inLanguage' => $tgLang,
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
    <meta name="citation_language" content="{{ $tgLang }}">
    <meta name="citation_abstract_html_url" content="{{ route('web.articles.show', $article->id) }}">
    @if ($pdf)
        <meta name="citation_pdf_url" content="{{ route('web.files.download', $pdf->id) }}">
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
    <div class="tg-crumbs">
        <div class="tg-crumbs-in">
            <x-tg.breadcrumb :items="[
                ['label' => __('Accueil'), 'url' => route('home')],
                ['label' => __('Publications'), 'url' => \App\Support\Menu::url('v2.issues.index', 'web.volumes.list')],
                ['label' => __('Article')],
            ]" />
        </div>
    </div>
@endsection

@section('web-content')
    @php
        $tgFiles = $article->files;
        $tgMainFile = $tgFiles->first(fn ($f) => str_ends_with(strtolower($f->path ?? ''), '.pdf')) ?? $tgFiles->first();
        $tgKeywords = collect(preg_split('/\s*[,;]\s*/u', (string) $article->keywords))->filter()->values();
        $tgDate = \Carbon\Carbon::parse($article->publication_date)->locale(app()->getLocale());
        $tgAuthors = \App\Support\ArticleCitation::authors($article);
        $tgCite = filled($article->citation) ? null : \App\Support\ArticleCitation::apa($article);
        $tgIssue = $article->issue;
        $tgIssuePublic = $tgIssue->status === \App\Models\Issue::STATUS_PUBLISHED;
        $tgLangLabel = config('tinga.article_languages.' . ($article->language ?: 'fr'), __('Français'));
        $tgFmt = fn ($d) => \Carbon\Carbon::parse($d)->locale(app()->getLocale())->isoFormat('D MMM YYYY');
        $tgPublic = $article->isPublished();
    @endphp
    <article class="tg-article">
        <div class="tg-article-meta">
            @if ($article->discipline)
                <x-tg.badge>{{ $article->discipline->name }}</x-tg.badge>
            @endif
            <span>{{ __('Article de recherche') }}{{ $article->received_at ? ' · ' . __('Reçu le :date', ['date' => $tgFmt($article->received_at)]) : '' }}{{ $article->accepted_at ? ' · ' . __('Accepté le :date', ['date' => $tgFmt($article->accepted_at)]) : '' }}</span>
            <span>{{ __('Publié le :date', ['date' => $tgDate->isoFormat('D MMMM YYYY')]) }}</span>
            @hasanyrole("admin|manager")
                @if ($article->status === 'PUBLISHED')
                    <form method="POST" action="{{ route('admin.articles.hide', $article->id) }}" style="display:inline"
                        onsubmit="return confirm('{{ __('Dépublier cet article ?') }}')">
                        @csrf
                        <button type="submit" class="tg-hidebtn">@lang('Cacher')</button>
                    </form>
                @endif
            @endhasanyrole
        </div>

        @if (\App\Support\Locale::isEnglish())
            @if ($article->title_en)
                <h1 lang="en">{{ $article->title_en }}</h1>
                <p class="tg-title-en" lang="fr">{{ $article->title }}</p>
            @else
                <h1 lang="fr">{{ $article->title }}</h1>
                <p class="tg-muted tg-fr-only">@lang('Disponible en français uniquement')</p>
            @endif
        @else
            <h1>{{ $article->title }}</h1>
            @if ($article->title_en)
                <p class="tg-title-en" lang="en">{{ $article->title_en }}</p>
            @endif
        @endif

        @if ($tgAuthors->isNotEmpty())
            <div class="tg-authors">
                @foreach ($tgAuthors as $author)
                    <div class="tg-author">
                        <strong>{{ $author['full'] }}</strong>
                        @if ($author['affiliation']){{ $author['affiliation'] }}@endif
                        @if ($author['orcid'])
                            <span class="tg-author-orcid">@lang('ORCID') <a href="https://orcid.org/{{ $author['orcid'] }}" target="_blank" rel="noopener">{{ $author['orcid'] }}</a></span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="tg-layout-side">
            <div>
                @if (\App\Support\Locale::isEnglish())
                    @if ($article->en_abstract)
                        <div class="tg-block tg-block-en">
                            <h2>@lang('Abstract')</h2>
                            <div class="tg-rich" lang="en">{!! $article->en_abstract !!}</div>
                        </div>
                    @endif
                    @if ($article->abstract)
                        <div class="tg-block">
                            <h2>{{ $article->en_abstract ? __('Résumé (en français)') : __('Abstract') }}</h2>
                            @unless ($article->en_abstract)
                                <p class="tg-muted tg-fr-only">@lang('Traduction anglaise non disponible : résumé affiché en français.')</p>
                            @endunless
                            <div class="tg-rich" lang="fr">{!! $article->abstract !!}</div>
                        </div>
                    @endif
                @else
                    <div class="tg-block">
                        <h2>@lang('Résumé')</h2>
                        <div class="tg-rich">{!! $article->abstract !!}</div>
                    </div>

                    @if ($article->en_abstract)
                        <div class="tg-block tg-block-en">
                            <h2>@lang('Abstract')</h2>
                            <div class="tg-rich" lang="en">{!! $article->en_abstract !!}</div>
                        </div>
                    @endif
                @endif

                @if ($tgKeywords->isNotEmpty())
                    <div class="tg-block">
                        <h2>@lang('Mots-clés')</h2>
                        <div class="tg-chips">
                            @foreach ($tgKeywords as $keyword)
                                <span class="tg-tag">{{ $keyword }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="tg-cite">
                    <div class="tg-cite-bar">
                        <h2>@lang('Comment citer cet article')</h2>
                        <button type="button" id="tg-copy-cite" hidden>@lang('Copier')</button>
                    </div>
                    @if ($tgCite)
                        <p class="tg-cite-text" id="tg-cite-text">{!! $tgCite['html'] !!}</p>
                    @else
                        <div class="tg-rich tg-cite-text" id="tg-cite-text">{!! $article->citation !!}</div>
                    @endif
                </div>

                @if ($article->references)
                    <div class="tg-block">
                        <h2>@lang('Références')</h2>
                        <div class="tg-rich">{!! $article->references !!}</div>
                    </div>
                @endif

                @if ($article->prefix)
                    <p><strong>@lang('Préfixe :') </strong>{{ $article->prefix }}</p>
                @endif
                @if ($article->comment)
                    <div class="tg-block">
                        <h2>@lang('Commentaires')</h2>
                        <div class="tg-rich">{!! $article->comment !!}</div>
                    </div>
                @endif
            </div>

            <aside>
                <div class="tg-box">
                    @if ($tgMainFile)
                        <a class="tg-btn tg-btn-primary" href="{{ route('web.files.download', $tgMainFile->id) }}">@lang('Télécharger le PDF')</a>
                    @endif
                    @if ($article->doi)
                        <h2>@lang('Identifiant DOI')</h2>
                        <p style="margin:0 0 4px"><a href="https://doi.org/{{ $article->doi }}" target="_blank" rel="noopener" style="word-break:break-all;font-weight:600">https://doi.org/{{ $article->doi }}</a></p>
                    @endif
                    <dl>
                        <dt>@lang('Publié dans')</dt>
                        <dd>
                            @if ($tgIssuePublic)
                                <a href="{{ route('v2.issues.show', $tgIssue->id) }}">{{ \App\Support\IssueLabel::long($tgIssue) }} ({{ \App\Support\IssueLabel::parution($tgIssue) }})</a>
                            @else
                                {{ $tgIssue->volume->title }} · {{ $tgIssue->title }}
                            @endif
                        </dd>
                        @if ($article->pages)
                            <dt>@lang('Pages')</dt>
                            <dd>{{ $article->pages }}</dd>
                        @endif
                        <dt>@lang('Langue')</dt>
                        <dd>{{ __($tgLangLabel) }}@if ($article->en_abstract) {{ __('(rés. EN)') }}@endif</dd>
                        <dt>@lang('Matricule')</dt>
                        <dd>{{ $article->display_matricule }}</dd>
                        <dt>@lang('Lien permanent')</dt>
                        <dd class="tg-permalink"><a href="{{ route('web.articles.show', $article->id) }}">{{ route('web.articles.show', $article->id) }}</a></dd>
                    </dl>
                </div>

                @if ($tgPublic)
                    <div class="tg-box">
                        <h2>@lang('Exporter la référence')</h2>
                        <div class="tg-exports">
                            <a href="{{ route('v2.articles.bibtex', $article->id) }}" download>@lang('BibTeX')</a>
                            <a href="{{ route('v2.articles.ris', $article->id) }}" download>@lang('RIS')</a>
                        </div>
                    </div>
                @endif

                @if ($tgFiles->isNotEmpty())
                    <div class="tg-box">
                        <h2>@lang('Fichier(s) associé(s)')</h2>
                        <ul>
                            @foreach ($tgFiles as $file)
                                <li><a href="{{ route('web.files.download', $file->id) }}">{{ $file->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="tg-box">
                    <h2>@lang('Articles similaires')</h2>
                    @if ($similors->isEmpty())
                        <p class="tg-muted" style="margin:0">@lang('Aucun article similaire trouvé.')</p>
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
@push('js')
    <script>
        (function () {
            var b = document.getElementById('tg-copy-cite'), t = document.getElementById('tg-cite-text');
            if (!b || !t) { return; }
            b.hidden = false;
            b.addEventListener('click', function () {
                var txt = t.textContent.trim();
                var done = function () { b.textContent = {{ Illuminate\Support\Js::from(__('Copié')) }}; setTimeout(function () { b.textContent = {{ Illuminate\Support\Js::from(__('Copier')) }}; }, 2000); };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(txt).then(done);
                } else {
                    var r = document.createRange(); r.selectNodeContents(t);
                    var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
                    try { document.execCommand('copy'); done(); } catch (e) {}
                }
            });
        })();
    </script>
@endpush
