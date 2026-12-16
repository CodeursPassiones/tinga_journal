@extends('v2.base')
@section('title', $call->title.' | Tɩ́ɩ́ŋá')
@section('description', $call->summary ?: \Illuminate\Support\Str::limit(strip_tags($call->body), 160))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
@endsection
@section('banner')
    <div class="tg-crumbs">
        <div class="tg-crumbs-in">
            <x-tg.breadcrumb :items="[['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Actualités'), 'url' => route('v2.news.index')], ['label' => __('Appels à contributions'), 'url' => route('v2.calls.index')], ['label' => $call->title]]" />
        </div>
    </div>
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <article class="tg-news-col tg-news-article">
        <span class="tg-tag {{ $call->isOpen() ? 'tg-tag-call' : 'tg-tag-closed' }}">{{ $call->isOpen() ? __('Appel ouvert') : __('Appel clos') }}</span>
        <h1>{{ $call->title }}</h1>

        <dl class="tg-call-facts">
            @if ($call->theme)<dt>@lang('Thème')</dt><dd>{{ $call->theme }}</dd>@endif
            @if ($call->deadline)<dt>@lang('Date limite')</dt><dd>{{ $call->deadline->translatedFormat('j F Y') }}</dd>@endif
            @if ($call->issue && $call->issue->status === \App\Models\Issue::STATUS_PUBLISHED)
                <dt>@lang('Numéro visé')</dt>
                <dd><a href="{{ route('v2.issues.show', $call->issue) }}">{{ $call->issue->title }}</a></dd>
            @endif
        </dl>

        @if ($call->summary)
            <p class="tg-subtitle">{{ $call->summary }}</p>
        @endif
        <div class="tg-md">{{ \App\Support\Markdown::render($call->body) }}</div>

        @if ($call->pdf_path)
            <a class="tg-pdf-link" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($call->pdf_path) }}" rel="noopener">
                <i aria-hidden="true">@lang('PDF')</i><span>@lang('Télécharger l\'appel à contributions (PDF)')</span>
            </a>
        @endif

        <div class="tg-news-actions">
            @if ($call->isOpen())
                <a class="tg-btn tg-btn-primary" href="{{ \App\Support\CallSubmitLink::url($call) }}">@lang('Soumettre pour cet appel')</a>
            @endif
            <a class="tg-btn tg-btn-outline" href="{{ route('v2.calls.index') }}">@lang('Tous les appels')</a>
        </div>
    </article>
@endsection
