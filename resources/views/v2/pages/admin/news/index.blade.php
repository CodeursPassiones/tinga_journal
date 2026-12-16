@extends('v2.pages.admin.base')
@section('title', 'Actualités - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
@endsection
@section('admin-content')
    <h1>Actualités</h1>
    <p class="tg-ad-lead">Créer, publier et supprimer les actualités de la revue.</p>
    @if (session('flash'))<div class="tg-ad-flash" role="status">{{ session('flash') }}</div>@endif

    <div class="tg-ad-toolbar">
        <form method="GET" action="{{ route('admin.news.index') }}">
            <div class="tg-field">
                <label class="tg-label" for="f-statut">Statut</label>
                <select name="statut" id="f-statut" class="tg-input">
                    <option value="">Tous</option>
                    <option value="draft" @selected($status === 'draft')>Brouillon</option>
                    <option value="published" @selected($status === 'published')>Publié</option>
                </select>
            </div>
            <button type="submit" class="tg-btn tg-btn-outline">Filtrer</button>
        </form>
        <a class="tg-btn tg-btn-primary" href="{{ route('admin.news.create') }}">Nouvelle actualité</a>
    </div>

    @if ($news->isEmpty())
        <p class="tg-ad-empty">Aucune actualité.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($news as $item)
                <li>
                    <div class="tg-ad-item">
                        <h3>{{ $item->title }}</h3>
                        <p class="tg-ad-meta">{{ $item->categoryLabel() }} ·
                            <span class="tg-ad-status tg-ad-status-{{ $item->status }}">{{ $item->status === 'published' ? 'Publié' : 'Brouillon' }}</span>
                            · {{ ($item->published_at ?? $item->updated_at)->translatedFormat('j F Y') }}</p>
                    </div>
                    <div class="tg-ad-actions">
                        <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('admin.news.edit', $item) }}" aria-label="Modifier {{ $item->title }}">Modifier</a>
                        <form class="tg-ad-inline" method="POST" action="{{ route('admin.news.toggle', $item) }}">@csrf
                            <button class="tg-btn tg-btn-outline tg-btn-sm" type="submit">{{ $item->status === 'published' ? 'Repasser en brouillon' : 'Publier' }}</button>
                        </form>
                        <details class="tg-ad-confirm">
                            <summary class="tg-btn tg-btn-danger tg-btn-sm">Supprimer</summary>
                            <form method="POST" action="{{ route('admin.news.destroy', $item) }}">@csrf @method('DELETE')
                                <p>Supprimer définitivement « {{ $item->title }} » ?</p>
                                <button class="tg-btn tg-btn-danger tg-btn-sm" type="submit">Confirmer la suppression</button>
                            </form>
                        </details>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    {{ $news->links('v2.partials.pagination') }}
@endsection
