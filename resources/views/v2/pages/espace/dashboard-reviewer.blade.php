<h3>Invitations en attente</h3>
@if ($reviewer['invitations']->isEmpty())
    <p class="tg-ad-empty">Aucune invitation en attente.</p>
@else
    <ul class="tg-sb-latest">
        @foreach ($reviewer['invitations'] as $a)
            <li><a href="{{ route('espace.reviews.show', $a) }}">{{ $a->submission->matricule }} : {{ $a->submission->title }}</a>
                <small>réponse attendue, échéance {{ $a->due_at?->translatedFormat('j F Y') ?? 'non fixée' }}</small></li>
        @endforeach
    </ul>
@endif
<h3>Évaluations à rendre</h3>
@if ($reviewer['todo']->isEmpty())
    <p class="tg-ad-empty">Aucune évaluation à rendre.</p>
@else
    <ul class="tg-sb-latest">
        @foreach ($reviewer['todo'] as $a)
            <li><a href="{{ route('espace.reviews.show', $a) }}">{{ $a->submission->matricule }} : {{ $a->submission->title }}</a>
                <small class="tg-wf-days @if ($a->isLate()) is-late @endif">échéance {{ $a->due_at?->translatedFormat('j F Y') ?? 'non fixée' }}</small></li>
        @endforeach
    </ul>
@endif
<p><a href="{{ route('espace.reviews.index') }}">Toutes mes évaluations</a></p>
