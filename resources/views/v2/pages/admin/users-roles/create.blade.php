@extends('v2.pages.admin.base')
@section('title', 'Inviter un utilisateur - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('admin-content')
    <h1>Inviter un utilisateur</h1>
    <p class="tg-ad-lead">L'invité reçoit un lien valable 7 jours pour choisir son mot de passe et accepter les conditions d'utilisation.</p>
    <div class="tg-cp-card">
        <form method="post" action="{{ route('admin.users-roles.invite') }}" novalidate>
            @csrf
            <div class="tg-cp-row">
                <x-tg.field name="firstname" label="Prénom *" required maxlength="100" />
                <x-tg.field name="lastname" label="Nom *" required maxlength="100" />
            </div>
            <x-tg.field name="email" type="email" label="Adresse électronique *" required maxlength="190" />
            <x-tg.field name="role" as="select" label="Rôle *" required :options="['author' => 'Auteur', 'reviewer' => 'Évaluateur', 'manager' => 'Gestion']" />
            <div class="tg-cp-actions">
                <button class="tg-btn tg-btn-primary" type="submit">Envoyer l'invitation</button>
                <a href="{{ route('admin.users-roles.index') }}">Annuler</a>
            </div>
        </form>
    </div>
@endsection
