@extends('v2.pages.admin.base')
@section('title', 'Disciplines - Administration')
@section('admin-content')
    <h1>Disciplines</h1>
    <p class="tg-ad-lead">Créer, modifier et supprimer les disciplines des articles.</p>

    @include('v2.pages.admin.partials.toolbar', [
        'url' => route('admin.disciplines.list'),
        'createModal' => '#addDisciplineModal',
        'createLabel' => 'Créer une discipline',
    ])

    @if ($disciplines->isEmpty())
        <p class="tg-ad-empty">Aucune discipline trouvée.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($disciplines as $discipline)
                <li class="parent">
                    <div class="tg-ad-item">
                        <h3 class="model-value">{{ $discipline->name }}</h3>
                    </div>
                    <div class="tg-ad-actions">
                        <button type="button" class="tg-btn tg-btn-outline tg-btn-sm" data-toggle="modal"
                            data-target="#UpdateDisciplineModal{{ $discipline->id }}"
                            aria-label="Modifier la discipline {{ $discipline->name }}">Modifier</button>
                        <button type="button" class="tg-btn tg-btn-danger tg-btn-sm modelDeleteBtn"
                            id="{{ $discipline->id }}" data-model-action="delete"
                            data-model-delete-url="{{ route('admin.disciplines.delete', $discipline->id) }}"
                            data-model-parent-selector="li.parent"
                            aria-label="Supprimer la discipline {{ $discipline->name }}">
                            <span class="normal-status">Supprimer</span>
                            <span class="indicateur d-none">Chargement...</span>
                        </button>
                    </div>
                </li>
                @include('v2.pages.admin.disciplines.update')
            @endforeach
        </ul>
    @endif

    {{ $disciplines->links('v2.partials.pagination') }}
    @include('v2.pages.admin.disciplines.create')
@endsection
@push('js')
    <script src="{{ asset('app-js/filter/filter.js') }}"></script>
    <script src="{{ asset('app-js/crud/post.js') }}"></script>
    <script src="{{ asset('app-js/crud/put.js') }}"></script>
    <script src="{{ asset('app-js/crud/delete.js') }}"></script>
@endpush
