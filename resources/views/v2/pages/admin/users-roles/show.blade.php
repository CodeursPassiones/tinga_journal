@extends('v2.pages.admin.base')
@section('title', $user->fullName().' - Utilisateurs et rôles')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('admin-content')
    <p><a href="{{ route('admin.users-roles.index') }}">&larr; Tous les utilisateurs</a></p>
    <h1>{{ $user->fullName() }}</h1>
    <p class="tg-ad-lead">{{ $user->email }} · <span class="tg-cp-st-{{ $user->status }}"><b>{{ $user->statusLabel() }}</b></span></p>
    @include('v2.pages.admin.users-roles.flash')

    <section class="tg-cp-card" aria-labelledby="u-infos">
        <h2 id="u-infos">Informations</h2>
        <dl class="tg-rv-dl">
            <dt>Institution</dt><dd>{{ $user->institution ?: 'Non renseignée' }}</dd>
            <dt>ORCID</dt><dd>{{ $user->orcid ?: 'Non renseigné' }}</dd>
            <dt>Langue</dt><dd>{{ $user->locale === 'en' ? 'English' : 'Français' }}</dd>
            <dt>Invité le</dt><dd>{{ $user->invited_at?->format('d/m/Y') ?: '—' }}</dd>
            <dt>CGU acceptées le</dt><dd>{{ $user->accepted_terms_at?->format('d/m/Y') ?: '—' }}</dd>
            <dt>Articles</dt><dd>{{ $articleCount }}</dd>
            <dt>Soumissions</dt><dd>{{ $submissionCount }}</dd>
        </dl>
    </section>

    <section class="tg-cp-card" aria-labelledby="u-roles">
        <h2 id="u-roles">Rôles</h2>
        @error('roles')
            <p class="tg-error" role="alert">{{ $message }}</p>
        @enderror
        <form method="post" action="{{ route('admin.users-roles.roles', $user) }}">
            @csrf
            <fieldset class="tg-cp-checks">
                <legend>Rôles attribués</legend>
                @foreach (\App\Models\User::ROLE_LABELS as $name => $label)
                    <div class="tg-check">
                        <input type="checkbox" id="role-{{ $name }}" name="roles[]" value="{{ $name }}" @checked($user->hasRole($name))>
                        <label for="role-{{ $name }}">{{ $label }}</label>
                    </div>
                @endforeach
            </fieldset>
            <button class="tg-btn tg-btn-primary" type="submit">Enregistrer les rôles</button>
        </form>
    </section>

    <section class="tg-cp-card" aria-labelledby="u-compte">
        <h2 id="u-compte">Compte</h2>
        @error('status')
            <p class="tg-error" role="alert">{{ $message }}</p>
        @enderror
        <div class="tg-cp-actions">
            @if ($user->status === 'invited')
                <form method="post" action="{{ route('admin.users-roles.reinvite', $user) }}">@csrf
                    <button class="tg-btn tg-btn-outline" type="submit">Renvoyer l'invitation</button></form>
            @endif
            @if ($user->isSuspended())
                <form method="post" action="{{ route('admin.users-roles.reactivate', $user) }}">@csrf
                    <button class="tg-btn tg-btn-primary" type="submit">Réactiver le compte</button></form>
            @elseif ($user->id !== auth()->id())
                <form method="post" action="{{ route('admin.users-roles.suspend', $user) }}" onsubmit="return confirm('Suspendre ce compte ? Son titulaire ne pourra plus se connecter.');">@csrf
                    <button class="tg-btn tg-btn-danger" type="submit">Suspendre le compte</button></form>
            @endif
            @if ($canDelete)
                <form method="post" action="{{ route('admin.users-roles.destroy', $user) }}" onsubmit="return confirm('Supprimer définitivement cet utilisateur ?');">@csrf
                    <button class="tg-btn tg-btn-danger" type="submit">Supprimer</button></form>
            @endif
        </div>
        @if (! $canDelete)
            <p class="tg-cp-note">La suppression n'est pas possible pour ce compte (compte personnel, liens avec des articles ou soumissions, ou dernier administrateur). Suspendez-le si nécessaire.</p>
        @endif
    </section>
@endsection
