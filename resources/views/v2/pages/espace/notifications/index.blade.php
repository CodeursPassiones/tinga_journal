@extends('v2.espace')
@section('title', __('Notifications') . ' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    <h1>@lang('Notifications')</h1>
    <p class="tg-ad-lead">@lang('Les événements qui vous concernent. Choisissez ce que vous recevez par courriel dans')
        @if (Route::has('espace.account'))<a href="{{ route('espace.account') }}#cp-notifications">@lang('Mon compte')</a>@else @lang('Mon compte') @endif.</p>

    <div class="tg-wf-card">
        <nav aria-label="@lang('Filtrer les notifications')" class="tg-nt-filters">
            @foreach (['toutes' => __('Toutes'), 'non-lues' => __('Non lues'), 'lues' => __('Lues')] as $key => $label)
                <a href="{{ route('espace.notifications.index', $key === 'toutes' ? [] : ['filtre' => $key]) }}"
                   aria-current="{{ $filter === $key ? 'page' : 'false' }}"
                   class="tg-nt-filter{{ $filter === $key ? ' is-active' : '' }}">{{ $label }}@if ($key === 'non-lues') ({{ $unread }})@endif</a>
            @endforeach
            @if ($unread > 0)
                <form method="post" action="{{ route('espace.notifications.read-all', $filter === 'toutes' ? [] : ['filtre' => $filter]) }}" class="tg-nt-readall">
                    @csrf
                    <button class="tg-btn tg-btn-outline" type="submit">@lang('Tout marquer comme lu')</button>
                </form>
            @endif
        </nav>

        @if ($notifications->isEmpty())
            <p class="tg-ad-empty">{{ $filter === 'non-lues' ? __('Aucune notification non lue.') : ($filter === 'lues' ? __('Aucune notification lue.') : __('Aucune notification.')) }}</p>
        @else
            <ul class="tg-nt-list">
                @foreach ($notifications as $n)
                    <li class="tg-nt-item{{ $n->read_at ? '' : ' is-unread' }}">
                        <form method="post" action="{{ route('espace.notifications.open', $n->id) }}">
                            @csrf
                            <button type="submit" class="tg-nt-link">
                                <span class="tg-nt-title">@unless ($n->read_at)<span class="tg-sr-only">@lang('Non lue :') </span>@endunless{{ $n->data['title'] ?? __('Notification') }}</span>
                                <span class="tg-nt-body">{{ $n->data['body'] ?? '' }}</span>
                                <time class="tg-nt-date" datetime="{{ $n->created_at->toIso8601String() }}">{{ $n->created_at->translatedFormat(__('j F Y, H \h i')) }}</time>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            {{ $notifications->links() }}
        @endif
    </div>
@endsection
