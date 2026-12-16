@extends('v2.pages.admin.base')
@section('title', 'Articles - Administration')
@section('admin-content')
    <h1>Articles</h1>
    <p class="tg-ad-lead">Ouvrez un article pour voir ses détails et le modifier, le publier ou le supprimer.</p>

    @if (session('success'))
        <div class="ev-ad-flash" role="status">{{ session('success') }}</div>
    @endif

    @include('v2.pages.admin.partials.toolbar', ['url' => route('admin.articles.list', $status)])

    @if ($articles->isEmpty())
        <p class="tg-ad-empty">Aucun article trouvé.</p>
    @else
        <ul class="tg-ad-articles">
            @foreach ($articles as $article)
                <li class="parent">
                    <details>
                        <summary>
                            <h3 class="model-value">{{ $article->title }}</h3>
                            <div class="tg-ad-meta">
                                <span>@formatDate($article->publication_date)</span>
                                <span>{{ $status === 'DRAFT' ? '' : $article->discipline->name }}</span>
                                <span>ID : {{ $article->display_matricule }}</span>
                                <span>{{ $article->user->lastname . ' ' . $article->user->firstname }}</span>
                            </div>
                        </summary>
                        <div class="tg-ad-article-body">
                            <img src="{{ asset($article->image_path) }}" alt="" class="user-article-list-admin-img">
                            <div>
                                <p class="tg-muted">@tempsEcoule($article->publication_date)</p>
                                <p>
                                    <strong>Auteurs :</strong>
                                    @if (!$article->articleUsers->isEmpty())
                                        @foreach ($article->articleUsers as $author)
                                            {{ $author->user->firstname . ' ' . $author->user->lastname }}
                                            ({{ $author->user->email }}){{ $author->user_id === auth()->user()->id ? ' (Vous)' : '' }}{{ !$loop->last ? ' ; ' : '' }}
                                        @endforeach
                                    @else
                                        Pas d'auteurs associés
                                    @endif
                                </p>
                                <p>{{ Str::limit($article->abstract, 100) }}...</p>

                                <div class="tg-ad-actions">
                                    @if ($article->state === 'VALID')
                                        @switch($article->status)
                                            @case('SUBMITTED')
                                                <form method="POST" action="{{ route('admin.articles.publish', $article->id) }}"
                                                    style="display:inline" onsubmit="return confirm('Publier cet article ?')">
                                                    @csrf
                                                    <button type="submit" class="tg-btn tg-btn-primary tg-btn-sm" id="shareArticle">Publier</button>
                                                </form>
                                                <a class="tg-btn tg-btn-outline tg-btn-sm"
                                                    href="{{ route('admin.articles.view.metadata', $article->matricule) }}">Modifier</a>
                                                <a class="tg-btn tg-btn-outline tg-btn-sm"
                                                    href="{{ route('web.articles.show', $article->id) }}" target="_blank" rel="noopener">Voir sur le site</a>
                                                <button type="button" class="tg-btn tg-btn-danger tg-btn-sm modelDeleteBtn"
                                                    data-model-action="delete" data-model-parent-selector="li.parent"
                                                    data-model-delete-url="{{ route('admin.articles.delete', $article->id) }}">
                                                    <span class="normal-status">Supprimer</span>
                                                    <span class="indicateur d-none">Chargement...</span>
                                                </button>
                                            @break

                                            @case('PUBLISHED')
                                                <form method="POST" action="{{ route('admin.articles.hide', $article->id) }}"
                                                    style="display:inline" onsubmit="return confirm('Dépublier cet article ?')">
                                                    @csrf
                                                    <button type="submit" class="tg-btn tg-btn-outline tg-btn-sm" id="hideArticle">Dépublier</button>
                                                </form>
                                                <a class="tg-btn tg-btn-outline tg-btn-sm"
                                                    href="{{ route('web.articles.show', $article->id) }}" target="_blank" rel="noopener">Voir sur le site</a>
                                            @break

                                            @default
                                        @endswitch
                                    @else
                                        <a class="tg-btn tg-btn-outline tg-btn-sm"
                                            href="{{ route('admin.articles.view.metadata', $article->matricule) }}">Modifier</a>
                                        <button type="button" class="tg-btn tg-btn-danger tg-btn-sm modelDeleteBtn"
                                            data-model-action="delete" data-model-parent-selector="li.parent"
                                            data-model-delete-url="{{ route('admin.articles.delete', $article->id) }}">
                                            <span class="normal-status">Supprimer</span>
                                            <span class="indicateur d-none">Chargement...</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </details>
                </li>
            @endforeach
        </ul>
    @endif

    {!! $articles->withQueryString()->links('v2.partials.pagination') !!}
@endsection
@push('js')
    <script src="{{ asset('app-js/filter/filter.js') }}"></script>
    <script src="{{ asset('app-js/crud/delete.js') }}"></script>
@endpush
