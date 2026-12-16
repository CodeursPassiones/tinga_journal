@extends('v2.espace')
@section('title', ($submission->matricule ?? 'Soumission').' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    @php
        $flow = ['received' => 'Reçue', 'in_review' => 'Évaluation', 'revisions' => 'Révisions', 'decision' => 'Décision', 'published' => 'Publiée'];
        $pos = match ($submission->stage) {
            'received' => 0, 'in_review' => 1, 'revisions' => 2, 'accepted', 'rejected' => 3, 'published' => 4, default => null,
        };
        $stopped = in_array($submission->stage, ['rejected', 'withdrawn'], true);
    @endphp
    <p><a href="{{ route('espace.submissions.index') }}">&larr; Mes soumissions</a></p>
    <p><span class="tg-sb-mat">{{ $submission->matricule }}</span> <span class="tg-st tg-st-{{ $submission->stageColor() }}">{{ $submission->stageLabel() }}</span></p>
    <h1>{{ $submission->title }}</h1>

    @if ($submission->stage === 'withdrawn')
        <p class="tg-ad-empty">Cette soumission a été retirée.</p>
    @else
        <ol class="tg-sb-bar" aria-label="Progression">
            @foreach (array_values($flow) as $i => $label)
                @php
                    $label = $i === 3 && $submission->stage === 'rejected' ? 'Refusée' : ($i === 3 && $submission->stage === 'accepted' ? 'Acceptée' : $label);
                    $cls = $pos === null ? '' : ($i < $pos ? 'is-done' : ($i === $pos ? ($submission->stage === 'rejected' ? 'is-stop' : 'is-current') : ''));
                @endphp
                <li class="{{ $cls }}" @if ($i === $pos) aria-current="step" @endif>{{ $label }}</li>
            @endforeach
        </ol>
    @endif

    @if ($submission->stage === 'revisions')
        <div class="tg-wf-banner" role="status">
            <h2>Action attendue : révisions demandées</h2>
            @if ($submission->revision_due_at)<p>Date limite : <b>{{ $submission->revision_due_at->translatedFormat('j F Y') }}</b>.</p>@endif
            @if ($decision && ! empty($decision->data['message']))<p class="tg-wf-text">{{ $decision->data['message'] }}</p>@endif
            <p><a class="tg-btn tg-btn-primary" href="{{ route('espace.submissions.revise', $submission) }}">Déposer la version révisée</a></p>
        </div>
    @elseif (in_array($submission->stage, ['accepted', 'rejected'], true) && $decision && ! empty($decision->data['message']))
        <section class="tg-sb-card" aria-labelledby="sb-dec">
            <h2 id="sb-dec">Message de la rédaction</h2>
            <p class="tg-wf-text">{{ $decision->data['message'] }}</p>
        </section>
    @endif

    <section class="tg-sb-card" aria-labelledby="sb-meta">
        <h2 id="sb-meta">Informations</h2>
        <dl class="tg-sb-dl">
            <dt>Titre en anglais</dt><dd>{{ $submission->title_en }}</dd>
            <dt>Type</dt><dd>{{ \App\Models\Submission::ARTICLE_TYPES[$submission->article_type] ?? '-' }}</dd>
            <dt>Discipline</dt><dd>{{ $submission->discipline?->name ?? '-' }}</dd>
            <dt>Langue</dt><dd>{{ \App\Models\Submission::languages()[$submission->language] ?? '-' }}</dd>
            <dt>Appel visé</dt><dd>{{ $submission->call?->title ?? 'Aucun (varia)' }}</dd>
            <dt>Envoyée le</dt><dd>{{ $submission->submitted_at?->translatedFormat('j F Y') }}</dd>
            <dt>Auteurs</dt><dd>{{ $submission->author->fullName() }}@foreach ($submission->coauthors ?? [] as $c), {{ $c['name'] }}@endforeach</dd>
            <dt>Résumé</dt><dd>{{ $submission->abstract }}</dd>
            <dt>Abstract</dt><dd>{{ $submission->abstract_en }}</dd>
            <dt>Mots-clés</dt><dd>{{ $submission->keywords }} / {{ $submission->keywords_en }}</dd>
        </dl>
    </section>

    <section class="tg-sb-card" aria-labelledby="sb-files">
        <h2 id="sb-files">Fichiers déposés</h2>
        @include('v2.pages.espace.submissions.partials-filelist', ['files' => $submission->files])
        @if ($submission->files->isEmpty())<p class="tg-ad-empty">Aucun fichier.</p>@endif
    </section>

    @if ($reviews->isNotEmpty())
        <section class="tg-sb-card" aria-labelledby="sb-rev">
            <h2 id="sb-rev">Avis des évaluateurs (anonymes)</h2>
            @foreach ($reviews as $r)
                <article class="tg-wf-reviewer">
                    <h3>{{ $r['label'] }} : {{ $r['verdict'] }}</h3>
                    <p class="tg-wf-text">{{ $r['comment'] }}</p>
                </article>
            @endforeach
        </section>
    @endif

    <section class="tg-sb-card" aria-labelledby="messages">
        <h2 id="messages">Messages avec la rédaction</h2>
        @include('v2.pages.espace.partials.thread', [
            'messages' => $messages,
            'mine' => fn ($m) => $m->user_id === auth()->id(),
            'labeler' => fn ($m) => $m->user_id === auth()->id() ? 'Vous' : 'Rédaction',
            'action' => route('espace.submissions.messages', $submission),
            'fieldId' => 'au-msg',
            'legend' => 'Votre message à la rédaction',
        ])
    </section>

    <section class="tg-sb-card" aria-labelledby="sb-hist">
        <h2 id="sb-hist">Historique</h2>
        @if ($events->isEmpty())
            <p class="tg-ad-empty">Aucun événement.</p>
        @else
            <ul class="tg-sb-files">
                @foreach ($events as $e)
                    <li><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->translatedFormat('j F Y, H:i') }}</time> {{ $e->text }}</li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($submission->stage === 'received')
        <section class="tg-sb-card" aria-labelledby="sb-wd">
            <h2 id="sb-wd">Retirer la soumission</h2>
            <p>Tant que la soumission est à l'étape « Reçue », vous pouvez la retirer. Cette action est définitive.</p>
            <details class="tg-ad-confirm">
                <summary class="tg-btn tg-btn-danger tg-btn-sm">Retirer cette soumission</summary>
                <form method="post" action="{{ route('espace.submissions.withdraw', $submission) }}">@csrf
                    <p>Confirmez-vous le retrait de « {{ $submission->title }} » ?</p>
                    <button class="tg-btn tg-btn-danger tg-btn-sm" type="submit">Confirmer le retrait</button>
                </form>
            </details>
        </section>
    @endif
@endsection
