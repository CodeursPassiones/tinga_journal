{{-- Accueil : numéro en cours (dernier numéro publié) et articles récents. Variables facultatives : $currentIssue, $recentArticles. --}}
@php
    $currentIssue = $currentIssue ?? app(\App\Services\IssueCatalog::class)->latestPublished();
    $recentArticles = $recentArticles ?? ($currentIssue
        ? \App\Models\Article::published()->where('issue_id', $currentIssue->id)->with('articleUsers.user')
            ->orderByRaw('order_in_issue IS NULL')->orderBy('order_in_issue')->orderByDesc('publication_date')->take(5)->get()
        : collect());
@endphp
<link rel="stylesheet" href="{{ asset('assets/css/v2/issues.css') }}">
@if ($currentIssue)
    <h2 class="tg-sec">@lang('Numéro en cours')</h2>
    <div class="tg-current-issue">
        <a href="{{ route('v2.issues.show', $currentIssue->id) }}" tabindex="-1" aria-hidden="true">
            @include('v2.pages.web.issues-v2._cover', ['issue' => $currentIssue])
        </a>
        <div>
            <span class="tg-type-badge">{{ $currentIssue->typeLabel() }}</span>
            <p class="tg-issue-code">{{ \App\Support\IssueLabel::short($currentIssue) }} · {{ \App\Support\IssueLabel::parution($currentIssue) }}</p>
            <h3 style="font-size:21px;margin:4px 0 10px"><a href="{{ route('v2.issues.show', $currentIssue->id) }}">{{ $currentIssue->title }}</a></h3>
            @if ($currentIssue->description)
                <p>{{ \Illuminate\Support\Str::limit($currentIssue->description, 220) }}</p>
            @endif
            <a class="tg-more" href="{{ route('v2.issues.show', $currentIssue->id) }}">@lang('Voir le sommaire')</a>
        </div>
    </div>
    @if ($recentArticles->isNotEmpty())
        <h2 class="tg-sec">@lang('Articles récents')</h2>
        <ul class="tg-arts">
            @foreach ($recentArticles as $a)
                <li class="tg-arts-noimg">
                    <div>
                        <h3 class="tg-art-title"><a href="{{ route('web.articles.show', $a->id) }}">{{ $a->title }}</a></h3>
                        <p class="tg-art-meta">{{ $a->articleUsers->map(fn ($au) => $au->user ? trim($au->user->firstname . ' ' . $au->user->lastname) : null)->filter()->implode(', ') }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endif
