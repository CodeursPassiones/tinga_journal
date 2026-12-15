@extends('v2.pages.admin.base')
@section('title', 'Volumes - Administration')
@section('admin-content')
    <h1>Volumes</h1>
    <p class="tg-ad-lead">Gestion des volumes de la revue et accès à leurs numéros.</p>

    @include('v2.pages.admin.partials.toolbar', [
        'url' => route('admin.volumes.list'),
        'createModal' => '#addVolumeModal',
        'createLabel' => 'Créer un volume',
        'sortOptions' => ['title' => 'Titre', 'year' => 'Année', 'created_at' => "Date d'ajout"],
    ])

    @if ($volumes->isEmpty())
        <p class="tg-ad-empty">Aucun volume trouvé.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($volumes as $volume)
                <li class="parent">
                    <div class="tg-ad-item">
                        <h3 class="model-value">Vol. {{ $volume->title . ' ' . $volume->year }}</h3>
                        <small>{{ $volume->issues->count() }} numéros</small>
                    </div>
                    <div class="tg-ad-actions">
                        <a href="{{ route('admin.issues.list', $volume->id) }}" class="tg-btn tg-btn-outline tg-btn-sm"
                            aria-label="Voir les numéros du volume {{ $volume->title . ' ' . $volume->year }}">Numéros</a>
                        <button type="button" class="tg-btn tg-btn-outline tg-btn-sm" data-toggle="modal"
                            data-target="#UpdateVolumeModal{{ $volume->id }}"
                            aria-label="Modifier le volume {{ $volume->title . ' ' . $volume->year }}">Modifier</button>
                        <button type="button" class="tg-btn tg-btn-danger tg-btn-sm modelDeleteBtn"
                            id="{{ $volume->id }}" data-model-action="delete"
                            data-model-parent-selector="li.parent"
                            data-model-delete-url="{{ route('admin.volumes.delete', $volume->id) }}"
                            data-model-delete-warning="Attention : un volume qui contient des numéros ne peut pas être supprimé, et la suppression d'un volume vide est définitive."
                            aria-label="Supprimer le volume {{ $volume->title . ' ' . $volume->year }}">
                            <span class="normal-status">Supprimer</span>
                            <span class="indicateur d-none">Chargement...</span>
                        </button>
                    </div>
                </li>
                @include('v2.pages.admin.volumes.update')
            @endforeach
        </ul>
    @endif

    {{ $volumes->links('v2.partials.pagination') }}
    @include('v2.pages.admin.volumes.create')
@endsection
@push('js')
    <script src="{{ asset('app-js/filter/filter.js') }}"></script>
    <script src="{{ asset('app-js/crud/post.js') }}"></script>
    <script src="{{ asset('app-js/crud/put.js') }}"></script>
    <script src="{{ asset('app-js/crud/delete.js') }}"></script>
@endpush
