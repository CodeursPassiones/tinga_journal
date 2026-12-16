@extends('v2.pages.admin.base')
@section('title', 'Messages de contact - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('admin-content')
    <h1>Messages de contact</h1>
    <p class="tg-ad-lead">{{ $unread }} non {{ $unread > 1 ? 'lus' : 'lu' }} sur {{ $messages->total() }}.</p>
    @include('v2.pages.admin.partials.flash')

    @if ($messages->isEmpty())
        <p class="tg-ad-empty">Aucun message reçu.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($messages as $m)
                <li>
                    <div class="tg-ad-item">
                        <h3 @class(['tg-ad-unread' => $m->read_at === null])><a href="{{ route('admin.contact-messages.show', $m) }}">{{ $m->subject }}</a></h3>
                        <small>{{ $m->name }} · {{ $m->created_at->format('d/m/Y H:i') }}
                            @if ($m->read_at === null)· <b>Non lu</b>@endif
                            @if ($m->handled_at)· Traité @endif</small>
                    </div>
                    <div class="tg-ad-actions">
                        <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('admin.contact-messages.show', $m) }}">Ouvrir</a>
                        @role('admin')
                            <form method="post" action="{{ route('admin.contact-messages.destroy', $m) }}" class="tg-ad-inline" onsubmit="return confirm('Supprimer définitivement ce message ?');">
                                @csrf
                                <button type="submit" class="tg-btn tg-btn-danger tg-btn-sm" aria-label="Supprimer le message « {{ $m->subject }} »">Supprimer</button>
                            </form>
                        @endrole
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    {{ $messages->links('v2.partials.pagination') }}
@endsection
