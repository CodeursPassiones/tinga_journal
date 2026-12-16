@extends(tg_layout('base'))
@section('banner')
    <section class="tg-hero tg-on-nuit" style="background-image: url('{{ asset('assets/images/welcomeimg/img-01.jpg') }}')">
        <div class="tg-hero-in">
            <div class="tg-hero-txt">
                <span class="tg-eyebrow">@lang('Revue scientifique · ISSN 3078-3992')</span>
                <h1>Tɩ́ɩ́ŋá</h1>
                <p class="tg-subtitle">@lang('Langues, Littératures, Arts et Culture')</p>
                <p class="tg-lead">@lang('Revue du Laboratoire Langues, Littératures et Développement (LaLD), Université de Kara. Langues, littératures, linguistique, arts, communication et culture.')</p>
                <div class="tg-hero-cta">
                    @if ($currentIssue)
                        <a class="tg-btn tg-btn-light" href="{{ route('v2.issues.show', $currentIssue->id) }}">{{ __('Numéro en cours : :label', ['label' => \App\Support\IssueLabel::long($currentIssue)]) }}</a>
                    @endif
                    @if ($tgSubmit = \App\Support\Menu::submitUrl())
                        <a class="tg-btn tg-btn-ghost" href="{{ $tgSubmit }}">@lang('Soumettre un article')</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
@section('web-content')
    <div class="tg-wrap">
        <div class="tg-layout-home">
            <nav class="tg-side tg-home-menu" aria-label="@lang('Rubriques de la revue')">
                @if ($issuesByYear->isNotEmpty())
                    <h2 class="tg-sec">@lang('Numéros')</h2>
                    <ul>
                        @foreach ($issuesByYear as $tgIssue)
                            <li><strong>{{ \App\Support\IssueLabel::year($tgIssue) ?? '' }}</strong> : <a href="{{ route('v2.issues.show', $tgIssue->id) }}">{{ \App\Support\IssueLabel::short($tgIssue) }}</a></li>
                        @endforeach
                        @if (Route::has('v2.issues.index'))<li><a href="{{ route('v2.issues.index') }}">@lang('Toutes les publications')</a></li>@endif
                    </ul>
                @endif
                @include('v2.partials.subnav-links')
            </nav>

            <div>
                @include('v2.partials.home.current-issue', ['currentIssue' => $currentIssue, 'recentArticles' => $recentArticles])
                @include('v2.partials.home.news', ['news' => $news])
                @include('v2.partials.home.events', ['events' => $events])
            </div>

            <aside class="tg-side" aria-label="@lang('Informations sur la revue')">
                @if (Route::has('v2.calls.show'))
                    @include('v2.partials.home.call')
                @endif
                @include('v2.partials.home.journal-card')
                @include('v2.partials.home.contact')
            </aside>
        </div>
    </div>
@endsection
