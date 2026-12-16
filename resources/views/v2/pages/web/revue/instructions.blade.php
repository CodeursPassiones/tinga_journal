@extends(tg_layout('base'))
@section('title', __('Instructions aux auteurs') . ' | Tɩ́ɩ́ŋá')
@section('description', __('Normes, instructions aux auteurs et aux rapporteurs, charte éthique de la revue Tɩ́ɩ́ŋá'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Auteurs et rapporteurs'),
        'heading' => __('Instructions'),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Instructions')]],
    ])
@endsection
@php
    $cards = [
        [__('Normes APA (7e éd.)'), __('Toutes les références suivent le style APA : citations dans le texte (auteur, année) et liste finale.'), ['apa'], 'web.instructions.normes', __('Normes éditoriales')],
        [__('Instructions aux auteurs'), __('Manuscrit anonymisé, résumés en français et en anglais, mots-clés, mise en forme. Modèles à télécharger.'), ['template', 'other'], 'web.instructions.normes', __('Lire les instructions')],
        [__('Instructions aux rapporteurs'), __('Grille d\'évaluation en double aveugle : pertinence, méthode, apport, forme.'), ['grid'], 'web.instructions.rapporteurs', __('Lire les instructions')],
        [__('Charte éthique'), __('Originalité, absence de plagiat, déclaration des conflits d\'intérêts et des financements.'), ['charter'], null, null],
    ];
@endphp
@section('web-content')
    <div class="tg-rv">
        <div class="tg-rv-cards">
            @foreach ($cards as [$title, $text, $cats, $route, $linkLabel])
                <section class="tg-rv-card" aria-labelledby="instr-{{ $loop->index }}">
                    <h3 id="instr-{{ $loop->index }}">{{ $title }}</h3>
                    <p>{{ $text }}</p>
                    @php($items = collect($cats)->flatMap(fn ($c) => $docs->get($c, collect())))
                    @if ($items->isNotEmpty())
                        <ul class="tg-rv-docs">
                            @foreach ($items as $d)
                                <li><a href="{{ Storage::disk('public')->url($d->path) }}" download>{{ $d->label }}</a>
                                    <small>({{ strtoupper(pathinfo($d->path, PATHINFO_EXTENSION)) }}@if ($d->size), {{ number_format($d->size / 1048576, 1, __(','), __(' ')) }} @lang('Mo') @endif)</small></li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($route && Route::has($route))
                        <a href="{{ route($route) }}">{{ $linkLabel }}</a>
                    @endif
                </section>
            @endforeach
        </div>
        @if ($url = \App\Support\Menu::submitUrl())
            <div class="tg-rv-cta">
                <p>@lang('Prêt·e à proposer un article ?')</p>
                <a class="tg-btn tg-btn-primary" href="{{ $url }}">@lang('Soumettre un article')</a>
            </div>
        @endif
    </div>
@endsection
