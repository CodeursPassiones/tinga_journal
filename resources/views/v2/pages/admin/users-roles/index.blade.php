@extends('v2.pages.admin.base')
@section('title', 'Utilisateurs et rôles - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/comptes.css') }}">
@endsection
@section('admin-content')
    <h1>Utilisateurs &amp; rôles</h1>
    <p class="tg-ad-lead">{{ $users->total() }} utilisateur{{ $users->total() > 1 ? 's' : '' }}.</p>
    @include('v2.pages.admin.users-roles.flash')

    <p><a class="tg-btn tg-btn-primary" href="{{ route('admin.users-roles.create') }}">Inviter un utilisateur</a></p>

    <form class="tg-cp-filters" method="get" action="{{ route('admin.users-roles.index') }}" role="search" aria-label="Filtrer les utilisateurs">
        <x-tg.field name="q" label="Recherche" :value="$filters['q'] ?? null" maxlength="100" />
        <x-tg.field name="role" as="select" label="Rôle" :value="$filters['role'] ?? ''" :options="['' => 'Tous'] + \App\Models\User::ROLE_LABELS" />
        <x-tg.field name="status" as="select" label="Statut" :value="$filters['status'] ?? ''" :options="['' => 'Tous'] + \App\Models\User::STATUSES" />
        <button class="tg-btn tg-btn-outline" type="submit">Filtrer</button>
    </form>

    @if ($users->isEmpty())
        <p class="tg-ad-empty">Aucun utilisateur ne correspond à ces critères.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($users as $u)
                <li>
                    <div class="tg-ad-item">
                        <h3><a href="{{ route('admin.users-roles.show', $u) }}">{{ $u->fullName() }}</a></h3>
                        <small>{{ $u->email }}@if ($u->institution) · {{ $u->institution }}@endif</small>
                        <ul class="tg-cp-roles" aria-label="Rôles">
                            @foreach ($u->roles as $r)
                                <li class="tg-cp-role">{{ \App\Models\User::ROLE_LABELS[$r->name] ?? $r->name }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <span class="tg-cp-st-{{ $u->status }}"><b>{{ $u->statusLabel() }}</b></span>
                    <div class="tg-ad-actions">
                        <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('admin.users-roles.show', $u) }}" aria-label="Ouvrir la fiche de {{ $u->fullName() }}">Fiche</a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    {{ $users->links('v2.partials.pagination') }}
@endsection
