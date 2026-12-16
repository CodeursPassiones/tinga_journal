@extends('v2.espace')
@section('title', 'Mon compte - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('web-content')
    <h1>Mon compte</h1>
    <p class="tg-ad-lead">Vos informations personnelles et votre mot de passe.</p>

    <section class="tg-cp-card" aria-labelledby="cp-profil">
        <h2 id="cp-profil">Profil</h2>
        <form method="post" action="{{ route('espace.profile.update') }}" novalidate>
            @csrf
            <div class="tg-cp-row">
                <x-tg.field name="firstname" label="Prénom *" :value="$user->firstname" autocomplete="given-name" required maxlength="100" />
                <x-tg.field name="lastname" label="Nom *" :value="$user->lastname" autocomplete="family-name" required maxlength="100" />
            </div>
            <div class="tg-field">
                <label class="tg-label" for="tg-email">Adresse électronique</label>
                <input class="tg-input tg-cp-readonly" id="tg-email" type="email" value="{{ $user->email }}" readonly aria-describedby="tg-email-help">
                <p class="tg-help" id="tg-email-help">L'adresse ne peut pas être modifiée ici. Contactez la rédaction en cas de changement.</p>
            </div>
            <x-tg.field name="institution" label="Institution" :value="$user->institution" autocomplete="organization" maxlength="190" />
            <x-tg.field name="orcid" label="Identifiant ORCID" :value="$user->orcid" maxlength="40" placeholder="0000-0002-1825-0097" />
            <x-tg.field name="bio" as="textarea" label="Notice biographique" :value="$user->bio" rows="4" maxlength="255" help="255 caractères au maximum." />
            <x-tg.field name="locale" as="select" label="Langue préférée" :value="$user->locale ?: 'fr'" :options="['fr' => 'Français', 'en' => 'English']" />
            <div class="tg-cp-actions"><button class="tg-btn tg-btn-primary" type="submit">Enregistrer</button></div>
        </form>
    </section>

    <section class="tg-cp-card" aria-labelledby="cp-mdp">
        <h2 id="cp-mdp">Changer de mot de passe</h2>
        <form method="post" action="{{ route('espace.profile.password') }}" novalidate>
            @csrf
            <x-tg.field name="current_password" type="password" label="Mot de passe actuel *" autocomplete="current-password" required />
            <div class="tg-cp-row">
                <x-tg.field name="password" type="password" label="Nouveau mot de passe *" autocomplete="new-password" required help="10 caractères minimum, avec au moins une lettre et un chiffre." />
                <x-tg.field name="password_confirmation" type="password" label="Confirmation *" autocomplete="new-password" required />
            </div>
            <div class="tg-cp-actions"><button class="tg-btn tg-btn-outline" type="submit">Changer le mot de passe</button></div>
        </form>
    </section>
@endsection
