@extends('v2.pages.auth.base')
@section('title', __('Mot de passe oublié') . ' | Tɩ́ɩ́ŋá')
@section('auth-title', __('Mot de passe oublié'))
@section('auth-lead', __('Indiquez l\'adresse liée à votre compte. Vous recevrez un lien pour choisir un nouveau mot de passe.'))

@section('guest-content')
    <form id="modelAddForm" data-model-add-url="{{ route('send.mail') }}" method="post" action="{{ route('send.mail') }}" novalidate>
        @csrf
        <x-tg.field name="email" type="email" :label="__('Adresse électronique')" autocomplete="email" required />
        <button class="tg-btn tg-btn-primary tg-auth-submit" type="submit" id="modelAddBtn">
                <span class="normal-status">@lang('Envoyer le lien')</span>
                <span class="indicateur d-none" role="status">@lang('Envoi en cours…')</span>
            </button>
    </form>
@endsection

@section('auth-links')
    <a href="{{ route('login') }}">@lang('Revenir à la connexion')</a>
@endsection
