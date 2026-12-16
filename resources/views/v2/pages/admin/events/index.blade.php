@extends('v2.pages.admin.base')
@section('title', 'Événements - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/events.css') }}">
@endsection
@section('admin-content')
    <div class="ev-ad-head">
        <h1>Événements</h1>
        <a class="tg-btn tg-btn-primary" href="{{ route('admin.events.create') }}">Nouvel événement</a>
    </div>
    <p class="tg-ad-lead">Colloques, séminaires, journées d'étude. Le statut « À venir » ou « Passé » est calculé d'après la date de fin.</p>

    @if (session('status'))
        <div class="ev-ad-flash" role="status">{{ session('status') }}</div>
    @endif

    @if ($events->isEmpty())
        <p class="tg-ad-empty">Aucun événement.</p>
    @else
        <div class="ev-ad-scroll">
            <div class="tg-ad-tablewrap">
            <table class="ev-ad-table">
                <thead>
                    <tr><th scope="col">Titre</th><th scope="col">Type</th><th scope="col">Dates</th><th scope="col">Période</th><th scope="col">Statut</th><th scope="col"><span class="tg-sr">Actions</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        @php $up = $event->isUpcoming(); @endphp
                        <tr>
                            <td><strong>{{ $event->title }}</strong></td>
                            <td>{{ $event->type }}</td>
                            <td>{{ \App\Support\EventPresenter::dateRange($event) }}</td>
                            <td><span class="ev-ad-status {{ $up ? 'is-upcoming' : '' }}">{{ $up ? 'À venir' : 'Passé' }}</span></td>
                            <td><span class="ev-ad-status {{ $event->status === 'published' ? 'is-upcoming' : 'is-draft' }}">{{ $event->status === 'published' ? 'Publié' : 'Brouillon' }}</span></td>
                            <td class="ev-ad-act">
                                <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('admin.events.edit', $event) }}" aria-label="Modifier {{ $event->title }}">Modifier</a>
                                <form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Supprimer définitivement cet événement, ses intervenants et ses fichiers ?');">
                                    @csrf
                                    <button type="submit" class="tg-btn tg-btn-danger tg-btn-sm" aria-label="Supprimer {{ $event->title }}">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
</div>
        </div>
        {{ $events->links('v2.partials.pagination') }}
    @endif
@endsection
