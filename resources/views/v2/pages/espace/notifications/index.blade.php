@extends('v2.espace')
@section('title', 'Notifications - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    <h1>Notifications</h1>
    <p class="tg-ad-lead">Les événements qui vous concernent. Choisissez ce que vous recevez par courriel dans
        @if (Route::has('espace.account'))<a href="{{ route('espace.account') }}#cp-notifications">Mon compte</a>@else Mon compte @endif.</p>

    <div class="tg-wf-card">
        <nav aria-label="Filtrer les notifications" class="tg-nt-filters">
            @foreach (['toutes' => 'Toutes', 'non-lues' => 'Non lues', 'lues' => 'Lues'] as $key => $label)
                <a href="{{ route('espace.notifications.index', $key === 'toutes' ? [] : ['filtre' => $key]) }}"
                   aria-current="{{ $filter === $key ? 'page' : 'false' }}"
                   class="tg-nt-filter{{ $filter === $key ? ' is-active' : '' }}">{{ $label }}@if ($key === 'non-lues') ({{ $unread }})@endif</a>
            @endforeach
            @if ($unread > 0)
                <form method="post" action="{{ route('espace.notifications.read-all', $filter === 'toutes' ? [] : ['filtre' => $filter]) }}" class="tg-nt-readall">
                    @csrf
                    <button class="tg-btn tg-btn-outline" type="submit">Tout marquer comme lu</button>
                </form>
            @endif
        </nav>

        @if ($notifications->isEmpty())
            <p class="tg-ad-empty">Aucune notification{{ $filter === 'non-lues' ? ' non lue' : ($filter === 'lues' ? ' lue' : '') }}.</p>
        @else
            <ul class="tg-nt-list">
                @foreach ($notifications as $n)
                    <li class="tg-nt-item{{ $n->read_at ? '' : ' is-unread' }}">
                        <form method="post" action="{{ route('espace.notifications.open', $n->id) }}">
                            @csrf
                            <button type="submit" class="tg-nt-link">
                                <span class="tg-nt-title">@unless ($n->read_at)<span class="tg-sr-only">Non lue : </span>@endunless{{ $n->data['title'] ?? 'Notification' }}</span>
                                <span class="tg-nt-body">{{ $n->data['body'] ?? '' }}</span>
                                <time class="tg-nt-date" datetime="{{ $n->created_at->toIso8601String() }}">{{ $n->created_at->translatedFormat('j F Y, H \h i') }}</time>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            {{ $notifications->links() }}
        @endif
    </div>
@endsection
