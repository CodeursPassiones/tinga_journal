@extends(tg_layout('base'))
@section('title', $title.' | Tɩ́ɩ́ŋá')
@section('description', $title.__(' de la revue Tɩ́ɩ́ŋá'))
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Informations légales'),
        'heading' => $title,
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => $title]],
    ])
@endsection
@section('web-content')
    @include('v2.partials.fr-only')
    <div class="tg-rv">
        <div class="tg-prose">{!! $html !!}</div>
    </div>
@endsection
