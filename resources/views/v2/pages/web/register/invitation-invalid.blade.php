@extends(tg_layout('base'))
@section('title', 'Invitation indisponible | Tɩ́ɩ́ŋá')
@section('robots', 'noindex,nofollow')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => 'Invitation',
        'heading' => 'Invitation indisponible',
        'crumbs' => [['label' => 'Accueil', 'url' => route('home')], ['label' => 'Invitation']],
    ])
@endsection
@section('web-content')
    <div class="tg-cp">
        <div class="tg-cp-box">
            <p>Cette invitation a déjà été utilisée ou a été remplacée par une invitation plus récente. Si votre compte est déjà activé, <a href="{{ route('login') }}">connectez-vous</a> ; sinon, demandez un nouvel envoi à la rédaction.</p>
        </div>
    </div>
@endsection
