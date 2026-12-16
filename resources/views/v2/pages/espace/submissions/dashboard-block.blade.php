@if (Route::has('espace.submissions.create'))
    <p><a class="tg-btn tg-btn-primary" href="{{ route('espace.submissions.create') }}">Nouvelle soumission</a></p>
@endif
@if (! empty($mine) && $mine->isNotEmpty())
    <h3>Dernières soumissions</h3>
    <ul class="tg-sb-latest">
        @foreach ($mine as $item)
            <li>
                <a href="{{ route('espace.submissions.show', $item) }}">{{ $item->title ?: 'Sans titre' }}</a>
                <span class="tg-st tg-st-{{ $item->stageColor() }}">{{ $item->stageLabel() }}</span>
                <small>{{ $item->matricule ?: 'Brouillon' }} · {{ $item->updated_at->translatedFormat('j F Y') }}</small>
            </li>
        @endforeach
    </ul>
    <p><a href="{{ route('espace.submissions.index') }}">Toutes mes soumissions</a></p>
@else
    <p class="tg-ad-empty">Vous n'avez pas encore de soumission.</p>
@endif
