@extends(tg_layout('base'))
@section('title', __('Vérifiez votre messagerie') . ' | Tɩ́ɩ́ŋá')
@section('robots', 'noindex,nofollow')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('banner')
    @include('v2.partials.pagehead', [
        'eyebrow' => __('Espace auteur'),
        'heading' => __('Vérifiez votre messagerie'),
        'crumbs' => [['label' => __('Accueil'), 'url' => route('home')], ['label' => __('Créer un compte')]],
    ])
@endsection
@section('web-content')
    <div class="tg-cp">
        <div class="tg-cp-box">
            @if (session('success'))
                <div class="tg-cp-ok" role="status">{{ session('success') }}</div>
            @endif
            <p>@lang('Si l\'adresse indiquée peut être utilisée, un courriel de confirmation vient d\'y être envoyé. Cliquez sur le lien qu\'il contient pour activer votre compte (valable 48 heures), puis connectez-vous.')</p>
            <p class="tg-cp-note">@lang('Rien reçu après quelques minutes ? Vérifiez vos courriers indésirables, ou demandez un nouvel envoi.')</p>
            <form method="post" action="{{ route('v2.verification.resend') }}" novalidate>
                @csrf
                <x-tg.field name="email" type="email" :label="__('Adresse électronique')" autocomplete="email" required />
                <button class="tg-btn tg-btn-outline" type="submit">@lang('Renvoyer le courriel de confirmation')</button>
            </form>
        </div>
    </div>
@endsection
