@extends('v2.pages.admin.articles.view.base')
@section('article-form')
    <section class="tg-ad-panel" aria-labelledby="tg-authors-title">
        <h2 id="tg-authors-title">Auteurs</h2>
        <div class="tg-ad-toolbar">
            <button type="button" class="tg-btn tg-btn-primary" data-toggle="modal" data-target="#addAuthorModal">Ajouter un auteur</button>
        </div>

        <div class="tg-ad-sync">
            <form class="modelUpdateForm" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap"
                data-model-update-url="{{ route('admin.articles.store.author.sync') }}">
                <input type="hidden" name="article_id" value="{{ $article->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="authors">Associer un auteur existant</label>
                    <select class="authors-select tg-input" name="user_id" id="authors">
                        <option value="">Choisissez un auteur</option>
                        @foreach ($authors as $author)
                            <option value="{{ $author->id }}">{{ $author->firstname . ' ' . $author->lastname }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" class="tg-btn tg-btn-outline modelUpdateBtn">
                    <span class="normal-status">Associer</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>

        @if ($article->articleUsers->isEmpty())
            <p class="tg-ad-empty">Aucun auteur ajouté.</p>
        @else
            <ul class="tg-ad-list">
                @foreach ($article->articleUsers as $articleUsers)
                    <li class="parent">
                        <img class="tg-ad-avatar" src="{{ asset($articleUsers->user->profile_picture) }}" alt="" width="44" height="44">
                        <div class="tg-ad-item">
                            <h3 class="model-value">{{ $articleUsers->user->firstname . ' ' . $articleUsers->user->lastname }}</h3>
                            <small>{{ $articleUsers->user->articleUsers->count() }} articles</small>
                        </div>
                        <div class="tg-ad-actions">
                            <button type="button" class="tg-btn tg-btn-danger tg-btn-sm modelDeleteBtn"
                                data-model-action="delete" data-model-parent-selector="li.parent"
                                data-model-delete-url="{{ route('admin.articles.author.detach', $articleUsers->id) }}"
                                aria-label="Retirer l'auteur {{ $articleUsers->user->firstname . ' ' . $articleUsers->user->lastname }}">
                                <span class="normal-status">Retirer</span>
                                <span class="indicateur d-none">Chargement...</span>
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    @include('v2.pages.admin.articles.view.forms.create-author')
@endsection
@push('js')
    <script src="{{ asset('app-js/crud/post.js') }}"></script>
    <script src="{{ asset('app-js/crud/put.js') }}"></script>
    <script src="{{ asset('app-js/crud/delete.js') }}"></script>
@endpush
