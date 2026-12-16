@extends(tg_layout('base'))
@section('title', 'La revue | Tɩ́ɩ́ŋá')
@section('description', 'Présentation, ligne éditoriale et comités de la revue Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'La revue',
        'heading' => 'À propos de ' . tinga_setting('journal.name'),
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'La revue']],
    ])
@endsection
@section('web-content')
    <div class="tg-rv">
        <div class="tg-prose">
            <h2>Présentation</h2>
            {!! $presentation !!}
            <h2>Ligne éditoriale</h2>
            {!! $editorialLine !!}
            @if (trim(strip_tags($ethics)) !== '')
                <h2>Éthique</h2>
                {!! $ethics !!}
            @endif
        </div>

        <h2 style="margin-top:32px">Comités</h2>
        <div class="tg-rv-cards tg-rv-cards3">
            @foreach ($committees as $committee)
                <section class="tg-rv-card" aria-labelledby="comite-{{ $committee->key }}">
                    <h3 id="comite-{{ $committee->key }}">{{ $committee->name }}</h3>
                    @if ($committee->members->isEmpty())
                        <p>Liste à venir.</p>
                    @else
                        <ul>
                            @foreach ($committee->members as $m)
                                <li>
                                    {{ trim(($m->title ? $m->title.' ' : '').$m->name) }}
                                    @if ($m->function) <small>, {{ $m->function }}</small> @endif
                                    @if ($m->institution) <small>({{ $m->institution }})</small> @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if (Route::has('web.administration.'.$committee->key))
                        <a href="{{ route('web.administration.'.$committee->key) }}">Page du comité</a>
                    @endif
                </section>
            @endforeach
        </div>

        <dl class="tg-rv-ident">
            <div><dt>ISSN (en ligne)</dt><dd>{{ tinga_setting('journal.issn') }}</dd></div>
            @if ($doiPrefix !== '')
                <div><dt>Préfixe DOI</dt><dd>{{ $doiPrefix }}</dd></div>
            @endif
        </dl>
    </div>
@endsection
