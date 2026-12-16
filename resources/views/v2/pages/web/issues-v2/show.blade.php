@extends(tg_layout('base'))
@php
    $tgLabel = \App\Support\IssueLabel::long($issue);
    $tgPdf = \App\Support\PublicFile::url($issue->full_pdf_path);
    $tgSize = \App\Support\PublicFile::humanSize($issue->full_pdf_size);
    $tgIssn = tinga_setting('journal.issn');
@endphp
@section('title', $issue->title . ' (' . $tgLabel . ') | Tɩ́ɩ́ŋá')
@section('description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($issue->description ?: $issue->typeLabel() . __(' de la revue Tɩ́ɩ́ŋá')))), 160))
@section('canonical', route('v2.issues.show', $issue->id))
@if (! empty($preview))
    @section('robots', 'noindex,nofollow')
@endif
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/issues.css') }}">
    @if (! empty($preview))
        <link rel="stylesheet" href="{{ asset('assets/css/v2/editor.css') }}">
    @endif
@endsection
@section('banner')
    @if (! empty($preview))
        <div class="tg-ed-banner" role="status">
            <strong>@lang('Aperçu réservé à la rédaction.')</strong>
            {{ __('Ce numéro est « :status » ; le public ne voit que les articles publiés.', ['status' => $issue->status === 'published' ? __('publié') : __('en brouillon')]) }}
            <a href="{{ route('admin.issues-v2.edit', $issue) }}">@lang('Retour à l\'édition du numéro')</a>
        </div>
    @endif
    <div class="tg-crumbs">
        <div class="tg-crumbs-in">
            <x-tg.breadcrumb :items="[['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Publications'), 'url' => route('v2.issues.index')], ['label' => $tgLabel]]" />
        </div>
    </div>
    <section class="tg-ihero">
        <div class="tg-ihero-in">
            @include('v2.pages.web.issues-v2._cover', ['issue' => $issue])
            <div>
                <span class="tg-type-badge">{{ $issue->typeLabel() }}</span>
                <h1>{{ $issue->title }}</h1>
                @if ($issue->description)
                    <p>{{ $issue->description }}</p>
                @endif
                <div class="tg-ihero-actions">
                    @if ($tgPdf)
                        <a class="tg-btn tg-btn-primary" href="{{ $tgPdf }}">{{ __('Télécharger le numéro complet (PDF:size)', ['size' => $tgSize ? ' · ' . $tgSize : '']) }}</a>
                    @endif
                    @if ($issue->doi)
                        <span>@lang('DOI :') <a href="https://doi.org/{{ $issue->doi }}" target="_blank" rel="noopener">{{ $issue->doi }}</a></span>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-wrap">
        <div class="tg-layout-side">
            <div class="tg-toc">
                <h2 class="tg-sec">@lang('Sommaire')</h2>
                @forelse ($groups as $discipline => $items)
                    <h2 class="tg-toc-group">{{ $discipline }}</h2>
                    <ol>
                        @foreach ($items as $article)
                            <li>
                                <span class="tg-toc-n">{{ sprintf('%02d', $article->toc_number) }}</span>
                                <div class="tg-toc-main">
                                    <h3><a href="{{ ! empty($preview) ? route('admin.editor.preview', $article) : route('web.articles.show', $article->id) }}">{{ $article->title }}</a></h3>
                                    <p>
                                        {{ $article->articleUsers->sortBy(fn ($au) => [$au->order ?: PHP_INT_MAX, $au->id])->map(fn ($au) => $au->user ? trim($au->user->firstname . ' ' . $au->user->lastname) : null)->filter()->implode(', ') }}
                                        @if ($article->pages) · p. {{ $article->pages }} @endif
                                    </p>
                                </div>
                                @if ($article->toc_pdf)
                                    <a class="tg-toc-pdf" href="{{ route('web.files.download', $article->toc_pdf->id) }}">@lang('PDF')</a>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @empty
                    <p class="tg-empty">@lang('Aucun article publié dans ce numéro pour le moment.')</p>
                @endforelse
            </div>

            <aside>
                <div class="tg-box">
                    <h2>@lang('Métadonnées du numéro')</h2>
                    <dl>
                        <dt>@lang('Type')</dt><dd><strong>{{ $issue->typeLabel() }}</strong></dd>
                        <dt>@lang('Volume / Numéro')</dt><dd><strong>{{ $issue->volume ? $issue->volume->title . ' · ' : '' }}{{ $issue->title }}</strong></dd>
                        <dt>@lang('Date de parution')</dt><dd><strong>{{ \App\Support\IssueLabel::parution($issue) }}</strong></dd>
                        @if ($issue->director)
                            <dt>@lang('Directeur du numéro')</dt><dd><strong>{{ $issue->director }}</strong></dd>
                        @endif
                        <dt>@lang('Articles')</dt><dd><strong>{{ $articleCount }}</strong></dd>
                        @if ($tgIssn)
                            <dt>ISSN</dt><dd><strong>{{ $tgIssn }}</strong></dd>
                        @endif
                        @if ($issue->doi)
                            <dt>@lang('DOI')</dt><dd><a href="https://doi.org/{{ $issue->doi }}" target="_blank" rel="noopener">{{ $issue->doi }}</a></dd>
                        @endif
                    </dl>
                    @if ($tgPdf)
                        <a class="tg-btn tg-btn-primary" style="margin:18px 0 0" href="{{ $tgPdf }}">@lang('Numéro complet')</a>
                    @endif
                </div>
            </aside>
        </div>
    </div>
@endsection
