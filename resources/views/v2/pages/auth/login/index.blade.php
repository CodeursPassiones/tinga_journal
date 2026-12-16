@extends('v2.pages.auth.base')
@section('title', __('Connexion') . ' | Tɩ́ɩ́ŋá')
@section('auth-title', __('Connexion'))
@section('auth-lead', __('Auteurs, évaluateurs et rédaction : accédez à votre espace.'))

@section('guest-content')
    <form id="modelAddForm" data-model-add-url="{{ route('login') }}" method="post" action="{{ route('login') }}" novalidate>
        @csrf
        <x-tg.field name="email" type="email" :label="__('Adresse électronique')" autocomplete="username" required />
        <x-tg.field name="password" type="password" :label="__('Mot de passe')" autocomplete="current-password" required />
        <div class="tg-check">
            <input type="checkbox" id="tg-remember" name="remember" value="1">
            <label for="tg-remember">@lang('Rester connecté')</label>
        </div>
        <button class="tg-btn tg-btn-primary tg-auth-submit" type="submit" id="modelAddBtn">
                <span class="normal-status">@lang('Se connecter')</span>
                <span class="indicateur d-none" role="status">@lang('Envoi en cours…')</span>
            </button>
    </form>
@endsection

@section('auth-links')
    <a href="{{ route('forgot-password') }}">@lang('Mot de passe oublié ?')</a>
    @if (Route::has('v2.register'))
        <a href="{{ route('v2.register') }}">@lang('Créer un compte')</a>
    @endif
@endsection
