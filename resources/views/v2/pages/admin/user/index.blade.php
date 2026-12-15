@extends('v2.pages.admin.base')
@section('title', 'Utilisateurs - Administration')
@section('admin-content')
    <h1>Utilisateurs</h1>
    <p class="tg-ad-lead">Gestion des comptes et de leurs rôles.</p>

    @include('v2.pages.admin.partials.toolbar', [
        'url' => route('admin.users.list'),
        'createModal' => '#addUserModal',
        'createLabel' => 'Ajouter un utilisateur',
        'sortOptions' => ['firstname' => 'Prénoms', 'lastname' => 'Nom', 'username' => 'Username', 'created_at' => "Date d'intégration"],
    ])

    @if ($users->isEmpty())
        <p class="tg-ad-empty">Aucun utilisateur trouvé.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($users as $user)
                <li class="parent">
                    <img class="tg-ad-avatar" src="{{ asset($user->profile_picture) }}" alt="" width="44" height="44">
                    <div class="tg-ad-item">
                        <h3 class="model-value">{{ $user->firstname . ' ' . $user->lastname }}</h3>
                        <small>{{ $user->articles->count() }} {{ $user->articles->count() > 1 ? 'articles' : 'article' }}</small>
                    </div>
                    <div class="tg-ad-actions">
                        <button type="button" class="tg-btn tg-btn-outline tg-btn-sm" data-toggle="modal"
                            data-target="#UpdateUserModal{{ $user->id }}"
                            aria-label="Modifier {{ $user->firstname . ' ' . $user->lastname }}">Modifier</button>
                        <button type="button" class="tg-btn tg-btn-danger tg-btn-sm modelDeleteBtn"
                            id="{{ $user->id }}" data-model-action="delete"
                            data-model-parent-selector="li.parent"
                            data-model-delete-url="{{ route('admin.users.delete', $user->id) }}"
                            aria-label="Supprimer {{ $user->firstname . ' ' . $user->lastname }}">
                            <span class="normal-status">Supprimer</span>
                            <span class="indicateur d-none">Chargement...</span>
                        </button>
                    </div>
                </li>
                @include('v2.pages.admin.user.update')
            @endforeach
        </ul>
    @endif

    {!! $users->withQueryString()->links('v2.partials.pagination') !!}
    @include('v2.pages.admin.user.create')
@endsection
@push('js')
    <script src="{{ asset('app-js/filter/filter.js') }}"></script>
    <script src="{{ asset('app-js/crud/post.js') }}"></script>
    <script src="{{ asset('app-js/crud/put.js') }}"></script>
    <script src="{{ asset('app-js/crud/delete.js') }}"></script>
@endpush
