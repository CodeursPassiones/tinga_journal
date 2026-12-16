@extends('v2.pages.admin.base')
@section('title', 'Appels à contributions - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
@endsection
@section('admin-content')
    <h1>Appels à contributions</h1>
    <p class="tg-ad-lead">Créer, publier, clore et supprimer les appels à contributions.</p>
    @if (session('flash'))<div class="tg-ad-flash" role="status">{{ session('flash') }}</div>@endif

    <div class="tg-ad-toolbar">
        <form method="GET" action="{{ route('admin.calls.index') }}">
            <div class="tg-field">
                <label class="tg-label" for="f-statut">Statut</label>
                <select name="statut" id="f-statut" class="tg-input">
                    <option value="">Tous</option>
                    @foreach (\App\Models\Call::STATUSES as $code => $label)
                        <option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tg-btn tg-btn-outline">Filtrer</button>
        </form>
        <a class="tg-btn tg-btn-primary" href="{{ route('admin.calls.create') }}">Nouvel appel</a>
    </div>

    @if ($calls->isEmpty())
        <p class="tg-ad-empty">Aucun appel.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($calls as $item)
                <li>
                    <div class="tg-ad-item">
                        <h3>{{ $item->title }}</h3>
                        <p class="tg-ad-meta"><span class="tg-ad-status tg-ad-status-{{ $item->status }}">{{ \App\Models\Call::STATUSES[$item->status] ?? $item->status }}</span>
                            @if ($item->deadline) · date limite {{ $item->deadline->translatedFormat('j F Y') }} @endif</p>
                    </div>
                    <div class="tg-ad-actions">
                        <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('admin.calls.edit', $item) }}" aria-label="Modifier {{ $item->title }}">Modifier</a>
                        <form class="tg-ad-inline" method="POST" action="{{ route('admin.calls.toggle', $item) }}">@csrf
                            <button class="tg-btn tg-btn-outline tg-btn-sm" type="submit">{{ $item->status === 'published' ? 'Repasser en brouillon' : 'Publier' }}</button>
                        </form>
                        <details class="tg-ad-confirm">
                            <summary class="tg-btn tg-btn-danger tg-btn-sm">Supprimer</summary>
                            <form method="POST" action="{{ route('admin.calls.destroy', $item) }}">@csrf @method('DELETE')
                                <p>Supprimer définitivement « {{ $item->title }} » ?</p>
                                <button class="tg-btn tg-btn-danger tg-btn-sm" type="submit">Confirmer la suppression</button>
                            </form>
                        </details>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    {{ $calls->links('v2.partials.pagination') }}
@endsection
