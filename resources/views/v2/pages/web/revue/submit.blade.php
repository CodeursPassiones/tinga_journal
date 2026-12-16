@extends(tg_layout('base'))
@section('title', __('Soumettre un article') . ' | Tɩ́ɩ́ŋá')
@section('description', __('Comment soumettre un article à la revue Tɩ́ɩ́ŋá'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Auteurs'),
        'heading' => __('Soumettre un article'),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Soumettre un article')]],
    ])
@endsection
@section('web-content')
    <div class="tg-rv">
        <p class="tg-lead">@lang('Les soumissions se font depuis votre espace auteur. Connectez-vous ou créez un compte pour déposer votre manuscrit et suivre son évaluation.')</p>
        <div class="tg-rv-two">
            <div>
                <h2>@lang('Comment soumettre')</h2>
                <ol class="tg-rv-steps">
                    <li><span class="tg-rv-n" aria-hidden="true">1</span><div><strong>@lang('Créez votre compte ou connectez-vous')</strong><br>@lang('Un compte par auteur, avec votre adresse électronique institutionnelle de préférence.')</div></li>
                    <li><span class="tg-rv-n" aria-hidden="true">2</span><div><strong>@lang('Remplissez le formulaire de soumission')</strong><br>@lang('Titre, résumés en français et en anglais, mots-clés, manuscrit anonymisé et déclarations.')</div></li>
                    <li><span class="tg-rv-n" aria-hidden="true">3</span><div><strong>@lang('Suivez l\'évaluation')</strong><br>@lang('Votre espace affiche l\'étape en cours, les avis des rapporteurs et les échanges avec la rédaction.')</div></li>
                </ol>
                <p>@lang('Avant de soumettre, lisez les')
                    <a href="{{ \App\Support\Menu::url('v2.instructions', 'web.instructions.normes') }}">@lang('normes éditoriales')</a>@lang('. Les articles doivent être inédits et sont soumis à un logiciel antiplagiat avant publication.')</p>
            </div>
            <aside>
                <div class="tg-rv-box">
                    <h2 style="font-size:18px">@lang('Espace auteur')</h2>
                    @auth
                        <a class="tg-btn tg-btn-primary" href="{{ \App\Support\Menu::url('espace.submissions.create', 'espace.dashboard') }}">@lang('Accéder à mon espace')</a>
                    @else
                        <a class="tg-btn tg-btn-primary" href="{{ route('login') }}">@lang('Se connecter pour soumettre')</a>
                        @if (Route::has('v2.register'))
                            <a class="tg-btn tg-btn-outline" href="{{ route('v2.register') }}">@lang('Créer un compte auteur')</a>
                        @endif
                    @endauth
                </div>
                @if ($call)
                    <div class="tg-rv-box">
                        <span class="tg-eyebrow">@lang('Appel en cours')</span>
                        <p style="margin:6px 0 4px"><strong>
                            @if (Route::has('v2.calls.index'))<a href="{{ route('v2.calls.index') }}">{{ $call->title }}</a>@else{{ $call->title }}@endif
                        </strong></p>
                        @if ($call->deadline)
                            <p class="tg-muted" style="margin:0">Propositions jusqu'au {{ $call->deadline->translatedFormat('j F Y') }}</p>
                        @endif
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection
