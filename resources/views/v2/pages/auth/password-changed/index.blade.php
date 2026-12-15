@extends('v2.pages.auth.base')
@section('title', 'Mot de passe modifié | Tɩ́ɩ́ŋá')
@section('auth-title', 'Mot de passe modifié')
@section('auth-lead', 'Votre mot de passe a bien été mis à jour. Vous pouvez maintenant vous connecter avec le nouveau.')

@section('guest-content')
    <a class="tg-btn tg-btn-primary tg-auth-submit" href="{{ route('login') }}">Se connecter</a>
@endsection
