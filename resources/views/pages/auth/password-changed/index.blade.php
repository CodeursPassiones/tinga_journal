@extends('pages.auth.base')
@section('banner')
    <x-banner title="Mot de passe modifié" main="Mot de passe modifié" />
@endsection
@section('guest-content')
    <div id="sj-content" class="sj-content">
        <div class="sj-registerarea">
            <div class="registernow">
                <div class="sj-borderheading">
                    <h3>Mot de passe modifié</h3>
                </div>
                <div class="sj-registerformholder">
                    <p>Votre mot de passe a bien été mis à jour. Vous pouvez maintenant vous connecter avec le nouveau.</p>
                    <div class="sj-btnarea">
                        <a class="sj-btn sj-btnactive" href="{{ route('login') }}">Se connecter</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
