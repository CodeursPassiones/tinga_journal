@extends(tg_layout('base'))
@section('title', 'Instructions aux auteurs | Tɩ́ɩ́ŋá')
@section('description', 'Normes, instructions aux auteurs et aux rapporteurs, charte éthique de la revue Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Auteurs et rapporteurs',
        'heading' => 'Instructions',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Instructions']],
    ])
@endsection
@php
    $cards = [
        ['Normes APA (7e éd.)', 'Toutes les références suivent le style APA : citations dans le texte (auteur, année) et liste finale.', ['apa'], 'web.instructions.normes', 'Normes éditoriales'],
        ['Instructions aux auteurs', 'Manuscrit anonymisé, résumés en français et en anglais, mots-clés, mise en forme. Modèles à télécharger.', ['template', 'other'], 'web.instructions.normes', 'Lire les instructions'],
        ['Instructions aux rapporteurs', 'Grille d\'évaluation en double aveugle : pertinence, méthode, apport, forme.', ['grid'], 'web.instructions.rapporteurs', 'Lire les instructions'],
        ['Charte éthique', 'Originalité, absence de plagiat, déclaration des conflits d\'intérêts et des financements.', ['charter'], null, null],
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
                                    <small>({{ strtoupper(pathinfo($d->path, PATHINFO_EXTENSION)) }}@if ($d->size), {{ number_format($d->size / 1048576, 1, ',', ' ') }} Mo @endif)</small></li>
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
                <p>Prêt·e à proposer un article ?</p>
                <a class="tg-btn tg-btn-primary" href="{{ $url }}">Soumettre un article</a>
            </div>
        @endif
    </div>
@endsection
