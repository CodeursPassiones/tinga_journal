@extends(tg_layout('base'))
@section('title', __('La revue') . ' | Tɩ́ɩ́ŋá')
@section('description', __('Présentation, ligne éditoriale et comités de la revue Tɩ́ɩ́ŋá'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('La revue'),
        'heading' => __('À propos de :name', ['name' => tinga_setting('journal.name')]),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('La revue')]],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-rv">
        <div class="tg-prose">
            <h2>@lang('Présentation')</h2>
            {!! $presentation !!}
            <h2>@lang('Ligne éditoriale')</h2>
            {!! $editorialLine !!}
            @if (trim(strip_tags($ethics)) !== '')
                <h2>@lang('Éthique')</h2>
                {!! $ethics !!}
            @endif
        </div>

        <h2 style="margin-top:32px">@lang('Comités')</h2>
        <div class="tg-rv-cards tg-rv-cards3">
            @foreach ($committees as $committee)
                <section class="tg-rv-card" aria-labelledby="comite-{{ $committee->key }}">
                    <h3 id="comite-{{ $committee->key }}">{{ $committee->name }}</h3>
                    @if ($committee->members->isEmpty())
                        <p>@lang('Liste à venir.')</p>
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
                        <a href="{{ route('web.administration.'.$committee->key) }}">@lang('Page du comité')</a>
                    @endif
                </section>
            @endforeach
        </div>

        <dl class="tg-rv-ident">
            <div><dt>@lang('ISSN (en ligne)')</dt><dd>{{ tinga_setting('journal.issn') }}</dd></div>
            @if ($doiPrefix !== '')
                <div><dt>@lang('Préfixe DOI')</dt><dd>{{ $doiPrefix }}</dd></div>
            @endif
        </dl>
    </div>
@endsection
