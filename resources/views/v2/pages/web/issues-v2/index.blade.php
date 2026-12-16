@extends(tg_layout('base'))
@section('title', 'Publications | Tɩ́ɩ́ŋá')
@section('description', 'Numéros publiés de la revue Tɩ́ɩ́ŋá : périodiques, numéros spéciaux, actes de colloque et ouvrages collectifs.')
@section('canonical', route('v2.issues.index') . (!$filtered && $issues->currentPage() > 1 ? '?page=' . $issues->currentPage() : ''))
@if ($filtered)
    @section('robots', 'noindex,follow')
@endif
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/issues.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Archives',
        'heading' => 'Publications',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Publications']],
    ])
@endsection
@section('web-content')
    <div class="tg-wrap">
        <div class="tg-layout-filter">
            <aside class="tg-filters" aria-label="Filtres">
                <form method="get" action="{{ route('v2.issues.index') }}" id="tg-pub-filters">
                    @if ($filters['sort'] !== 'recent')
                        <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                    @endif
                    <div>
                        <label class="tg-sr-only" for="tg-pub-q">Rechercher un titre</label>
                        <div class="tg-inline-form">
                            <input id="tg-pub-q" type="search" name="q" placeholder="Rechercher un titre…" value="{{ $filters['q'] }}">
                            <button type="submit">Chercher</button>
                        </div>
                    </div>

                    <fieldset style="border:0;padding:0;margin:26px 0 0;min-width:0">
                        <legend><h2 style="margin:0 0 12px;padding-bottom:8px;border-bottom:2px solid var(--tg-olive);font-family:var(--tg-sans);font-size:12px;letter-spacing:1px;text-transform:uppercase;font-weight:700">Type</h2></legend>
                        <div class="tg-checks">
                            @foreach (\App\Models\Issue::TYPES as $code => $label)
                                <label for="tg-type-{{ $code }}">
                                    <input id="tg-type-{{ $code }}" type="checkbox" name="type[]" value="{{ $code }}" @checked(in_array($code, $filters['type']))>
                                    <span>{{ $label }}</span><em>({{ $typeCounts[$code] }})</em>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div style="margin-top:26px">
                        <label for="tg-pub-lang"><h2>Langue</h2></label>
                        <select class="tg-select" id="tg-pub-lang" name="lang">
                            <option value="">Toutes les langues</option>
                            @foreach ($languages as $code => $label)
                                <option value="{{ $code }}" @selected($filters['lang'] === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="margin-top:26px">
                        <label for="tg-pub-year"><h2>Année</h2></label>
                        <select class="tg-select" id="tg-pub-year" name="year">
                            <option value="">Toutes</option>
                            @foreach ($years as $year)
                                <option value="{{ $year }}" @selected($filters['year'] === (string) $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="tg-filter-actions">
                        <button type="submit" class="tg-btn tg-btn-primary">Appliquer</button>
                        <a class="tg-btn tg-btn-outline" href="{{ route('v2.issues.index') }}">Réinitialiser</a>
                    </div>
                </form>
            </aside>

            <div>
                <div class="tg-results-bar">
                    <span>{{ $issues->total() }} publication(s) · {{ \Illuminate\Support\Str::lower($sorts[$filters['sort']]) }}</span>
                    <form class="tg-sort-form" method="get" action="{{ route('v2.issues.index') }}" id="tg-pub-sort">
                        @if ($filters['q'] !== '') <input type="hidden" name="q" value="{{ $filters['q'] }}"> @endif
                        @foreach ($filters['type'] as $t) <input type="hidden" name="type[]" value="{{ $t }}"> @endforeach
                        @if ($filters['lang'] !== '') <input type="hidden" name="lang" value="{{ $filters['lang'] }}"> @endif
                        @if ($filters['year'] !== '') <input type="hidden" name="year" value="{{ $filters['year'] }}"> @endif
                        <label class="tg-sr-only" for="tg-pub-sortby">Trier par</label>
                        <select class="tg-select" id="tg-pub-sortby" name="sort">
                            @foreach ($sorts as $code => $label)
                                <option value="{{ $code }}" @selected($filters['sort'] === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit">Trier</button>
                    </form>
                </div>

                @if ($issues->isEmpty())
                    <p class="tg-empty">Aucune publication ne correspond à vos filtres. <a href="{{ route('v2.issues.index') }}">Réinitialiser les filtres</a></p>
                @else
                    <ul class="tg-issue-grid">
                        @foreach ($issues as $issue)
                            @php
                                $langLabels = collect($issue->language_codes)->map(fn ($c) => config('tinga.article_languages.' . $c, strtoupper($c)))->implode(', ');
                            @endphp
                            <li>
                                <a class="tg-issue-card" href="{{ route('v2.issues.show', $issue->id) }}">
                                    @include('v2.pages.web.issues-v2._cover', ['issue' => $issue])
                                    <div class="tg-issue-body">
                                        <span class="tg-type-badge">{{ $issue->typeLabel() }}</span>
                                        <div class="tg-issue-code">{{ \App\Support\IssueLabel::short($issue) }}</div>
                                        <h2>{{ $issue->title }}</h2>
                                        <p class="tg-issue-meta">{{ \App\Support\IssueLabel::parution($issue) }} · {{ $issue->published_articles_count }} article(s)@if ($langLabels !== '') · {{ $langLabels }}@endif</p>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    {!! $issues->links('v2.partials.pagination') !!}
                @endif
            </div>
        </div>
    </div>
@endsection
@push('js')
    <script>
        (function () {
            var s = document.getElementById('tg-pub-sortby');
            if (s) { s.addEventListener('change', function () { s.form.submit(); }); }
        })();
    </script>
@endpush
