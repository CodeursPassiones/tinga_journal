@extends('v2.pages.auth.base')
@section('title', __('Nouveau mot de passe') . ' | Tɩ́ɩ́ŋá')
@section('auth-title', __('Nouveau mot de passe'))

@section('guest-content')
    <form id="modelAddForm" data-model-add-url="{{ route('password.update') }}" method="post" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-tg.field name="email" type="email" :label="__('Adresse électronique')" autocomplete="email" :value="$email ?? ''" required />
        <x-tg.field name="password" type="password" :label="__('Nouveau mot de passe')" autocomplete="new-password" required />
        <x-tg.field name="password_confirmation" type="password" :label="__('Confirmation du mot de passe')" autocomplete="new-password" required />
        <button class="tg-btn tg-btn-primary tg-auth-submit" type="submit" id="modelAddBtn">
                <span class="normal-status">@lang('Enregistrer le mot de passe')</span>
                <span class="indicateur d-none" role="status">@lang('Envoi en cours…')</span>
            </button>
    </form>
@endsection

@section('auth-links')
    <a href="{{ route('login') }}">@lang('Revenir à la connexion')</a>
@endsection
