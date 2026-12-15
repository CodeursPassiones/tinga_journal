@extends('v2.pages.admin.base')
@section('title', 'Numéros - Administration')
@section('admin-content')
    <a class="tg-ad-back" href="{{ route('admin.volumes.list') }}">&larr; Retour aux volumes</a>
    <h1>Vol. {{ $volume->title }} {{ $volume->year }} : numéros</h1>
    <p class="tg-ad-lead">Gestion des numéros de ce volume.</p>

    @include('v2.pages.admin.partials.toolbar', [
        'url' => route('admin.issues.list', $volume->id),
        'createModal' => '#addIssueModal',
        'createLabel' => 'Créer un numéro',
        'sortOptions' => ['number' => 'Numéro', 'publication_date' => 'Date de publication'],
    ])

    @if ($issues->isEmpty())
        <p class="tg-ad-empty">Aucun numéro trouvé.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($issues as $issue)
                <li class="parent">
                    <div class="tg-ad-item">
                        <h3 class="model-value">No. {{ $issue->title }}</h3>
                        <small>@formatDateOnly($issue->publication_date)</small>
                    </div>
                    <div class="tg-ad-actions">
                        <a href="{{ route('web.articles.list', ['issue_id' => $issue->id]) }}" class="tg-btn tg-btn-outline tg-btn-sm"
                            aria-label="Voir les articles du numéro {{ $issue->title }}">Articles</a>
                        <button type="button" class="tg-btn tg-btn-outline tg-btn-sm" data-toggle="modal"
                            data-target="#UpdateIssueModal{{ $issue->id }}"
                            aria-label="Modifier le numéro {{ $issue->title }}">Modifier</button>
                        <button type="button" class="tg-btn tg-btn-danger tg-btn-sm modelDeleteBtn"
                            id="{{ $issue->id }}" data-model-action="delete"
                            data-model-parent-selector="li.parent"
                            data-model-delete-url="{{ route('admin.issues.delete', $issue->id) }}"
                            aria-label="Supprimer le numéro {{ $issue->title }}">
                            <span class="normal-status">Supprimer</span>
                            <span class="indicateur d-none">Chargement...</span>
                        </button>
                    </div>
                </li>
                @include('v2.pages.admin.issues.update')
            @endforeach
        </ul>
    @endif

    {{ $issues->links('v2.partials.pagination') }}
    @include('v2.pages.admin.issues.create')
@endsection
@push('js')
    <script src="{{ asset('app-js/filter/filter.js') }}"></script>
    <script src="{{ asset('app-js/crud/post.js') }}"></script>
    <script src="{{ asset('app-js/crud/put.js') }}"></script>
    <script src="{{ asset('app-js/crud/delete.js') }}"></script>
@endpush
