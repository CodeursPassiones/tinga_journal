@extends(tg_layout('base'))
@section('title', __('Articles') . ' | Tɩ́ɩ́ŋá')
@php
    $filtered = request()->hasAny(['discipline', 'search', 'issue_id', 'issue_title', 'period', 'sort_order', 'sort_by', 'limit']);
    $pageTitle = $issue ? __('Liste des articles du Numéro : :title (:date)', ['title' => $issue->title, 'date' => \Carbon\Carbon::parse($issue->publication_date)->locale(app()->getLocale())->isoFormat('D MMMM YYYY')]) : __('Liste des articles');
@endphp
@section('canonical', route('web.articles.list') . (!$filtered && (int) request('page', 1) > 1 ? '?page=' . (int) request('page') : ''))
@if ($filtered)
    @section('robots', 'noindex,follow')
@endif

@section('description',
    'La revue Tɩ́ɩ́ŋá est le fruit d\'une initiative académique portée par le Laboratoire Langues,
    Littératures et Développement (LaLD)')
@section('keywords', 'tinga,revue tinga,"la Revue Langues, Littératures, Arts et Culture", LaLD, "CAMES" ')
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Archives',
        'heading' => $pageTitle,
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Articles')]],
    ])
@endsection
@section('web-content')
    <div class="tg-wrap">
        <div class="tg-layout-filter">
            <aside class="tg-filters" aria-label="@lang('Filtres')">
                {{-- Les identifiants (searchForm, issueForm, filterForm, sortBy…) sont ceux utilisés par app-js/web/article/filter.js. --}}
                <div>
                    <form class="tg-inline-form" id="searchForm" role="search" method="get" action="{{ route('web.articles.list') }}">
                        <label class="tg-sr" for="tg-search">@lang('Rechercher un titre ou un résumé')</label>
                        <input id="tg-search" type="search" name="search" placeholder="@lang('Rechercher un titre…')" value="{{ request('search') }}">
                        <button type="submit" id="searchBtn">@lang('Chercher')</button>
                    </form>
                </div>

                <div>
                    <h2>@lang('Par numéro')</h2>
                    <form class="tg-inline-form" id="issueForm" method="get" action="{{ route('web.articles.list') }}">
                        <label class="tg-sr" for="tg-issue">@lang('Numéro')</label>
                        <input id="tg-issue" type="search" name="issue" placeholder="@lang('Numéro no')">
                        <button type="submit" id="issueBtn">@lang('OK')</button>
                    </form>
                </div>

                <div class="tg-recent">
                    <h2>@lang('Numéros récents')</h2>
                    <ul class="tg-plain">
                        <li>
                            <a href="{{ route('web.articles.list') }}"><span>@lang('Voir tout')</span><em>({{ $counts['all'] }})</em></a>
                        </li>
                        @foreach ($latestIssues as $index => $latestIssue)
                            <li>
                                <a href="{{ route('web.articles.list', ['issue_id' => $latestIssue->id]) }}">
                                    <span>
                                        @if ($index === 0)
                                            @lang('Numéro courant')
                                        @else
                                            @formatDateOnly($latestIssue->publication_date)
                                            ({{ $latestIssue->title }})
                                        @endif
                                    </span>
                                    <em>({{ $latestIssue->articles->count() }})</em>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <form id="filterForm" action="{{ route('web.articles.list') }}" method="get">
                    <div>
                        <h2>@lang('Par disciplines')</h2>
                        <div class="tg-checks">
                            <label for="sj-viewall">
                                <input id="sj-viewall" type="checkbox" name="discipline[]" value=""
                                    @if (!request()->has('discipline') || in_array('', request()->get('discipline', []))) checked @endif>
                                <span>@lang('Voir tout')</span><em>({{ $counts['all'] }})</em>
                            </label>
                            @foreach ($disciplines as $discipline)
                                <label for="sj-{{ $discipline->id }}">
                                    <input id="sj-{{ $discipline->id }}" type="checkbox" name="discipline[]"
                                        value="{{ $discipline->name }}"
                                        @if (request()->has('discipline') && in_array($discipline->name, request()->get('discipline', []))) checked @endif>
                                    <span>{{ $discipline->name }}</span><em>({{ $discipline->articles->count() }})</em>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div style="margin-top: 26px">
                        <h2>@lang('Par période')</h2>
                        <div class="tg-checks">
                            <label for="sj-viewallthree">
                                <input id="sj-viewallthree" type="checkbox" name="period[]" value=""
                                    @if (!request()->has('period') || in_array('', request()->get('period', []))) checked @endif>
                                <span>@lang('Toutes les périodes')</span><em>({{ $counts['all'] }})</em>
                            </label>
                            @foreach ([
                                'today' => ['sj-today', __("Aujourd'hui")],
                                'this_week' => ['sj-thisweek', __('Cette semaine')],
                                'this_month' => ['sj-thismonth', __('Ce mois')],
                                'this_year' => ['sj-thisyear', __('Cette année')],
                                'last_year' => ['sj-lastyear', __("L'année passée")],
                                'last_10_years' => ['sj-last10years', __('10 dernières années')],
                            ] as $periodKey => [$periodId, $periodLabel])
                                <label for="{{ $periodId }}">
                                    <input id="{{ $periodId }}" type="checkbox" name="period[]" value="{{ $periodKey }}"
                                        @if (request()->has('period') && in_array($periodKey, request()->get('period', []))) checked @endif>
                                    <span>{{ $periodLabel }}</span><em>({{ $counts[$periodKey] }})</em>
                                </label>
                            @endforeach
                        </div>
                        <div class="tg-filter-actions">
                            <button type="button" class="tg-btn tg-btn-primary" id="filterSubmitBtn">@lang('Appliquer')</button>
                            <button type="button" class="tg-btn tg-btn-outline" id="filterResetBtn">@lang('Réinitialiser')</button>
                        </div>
                    </div>
                </form>
            </aside>

            <div>
                <div class="tg-results-bar">
                    <span>{{ __('Affichage de :from à :to sur :total article(s)', ['from' => $articles->firstItem(), 'to' => $articles->lastItem(), 'total' => $articles->total()]) }}</span>
                    <form class="tg-sort" id="sortForm" onsubmit="return false">
                        <label>@lang('Ordonner par')
                            <select name="sort_by" id="sortBy">
                                <option value=""></option>
                                <option value="publication_date" {{ request('sort_by') == 'publication_date' ? 'selected' : '' }}>@lang('Date de publication')</option>
                                <option value="title" {{ request('sort_by') == 'title' ? 'selected' : '' }}>@lang('Titre')</option>
                            </select>
                        </label>
                        <label>@lang('Arrangement')
                            <select name="sort_order" id="sortOrder">
                                <option value=""></option>
                                <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>@lang('Décroissant')</option>
                                <option value="asc" {{ request('sort_order') == 'asc' ? 'selected' : '' }}>@lang('Croissant')</option>
                            </select>
                        </label>
                        <label>@lang('Afficher')
                            <select name="limit" id="sortLimit">
                                <option value=""></option>
                                @foreach ([1, 2, 3, 10, 20, 50] as $limitOption)
                                    <option value="{{ $limitOption }}" {{ request('limit') == $limitOption ? 'selected' : '' }}>{{ $limitOption }}</option>
                                @endforeach
                            </select>
                        </label>
                    </form>
                </div>

                @if ($issue)
                    @auth
                        <div class="tg-notice">
                            <p style="margin-bottom: 10px">@lang('Voulez-vous publier un article pour ce numéro ?')</p>
                            <x-tg.button :href="route('admin.articles.view.metadata', ['issue_id' => $issue->id])">@lang('Publier dans ce numéro')</x-tg.button>
                        </div>
                    @endauth
                @endif

                @if ($articles->isEmpty())
                    <p class="tg-empty">@lang('Aucun article trouvé.')</p>
                @else
                    <ul class="tg-arts">
                        @foreach ($articles as $article)
                            <li>
                                <img class="tg-art-img" src="{{ asset($article->image_path) }}" alt="" width="84" height="84" loading="lazy">
                                <div>
                                    <h2 class="tg-art-title"><a href="{{ route('web.articles.show', $article->id) }}">{{ $article->title }}</a></h2>
                                    <p class="tg-art-meta">
                                        <time datetime="{{ \Carbon\Carbon::parse($article->publication_date)->toDateString() }}">@formatDateOnly($article->publication_date)</time>
                                        @if ($article->articleUsers->isNotEmpty())
                                            · {{ $article->articleUsers->map(fn ($a) => $a->user->lastname)->implode(', ') }}
                                        @endif
                                    </p>
                                    <p class="tg-art-abs">{{ Str::limit($article->abstract, 100, '…') }}</p>
                                    <a class="tg-more" href="{{ route('web.articles.show', $article->id) }}">@lang('Voir le contenu')</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    {!! $articles->withQueryString()->links('v2.partials.pagination') !!}
                @endif
            </div>
        </div>
    </div>
@endsection
@push('js')
    <script src="{{ asset('app-js/web/article/filter.js') }}"></script>
@endpush
