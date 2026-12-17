@extends('v2.espace')
@section('title', ($submission->matricule ?? 'Soumission').' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    @php
        $flow = ['received' => __('Reçue'), 'in_review' => __('Évaluation'), 'revisions' => __('Révisions'), 'decision' => __('Décision'), 'published' => __('Publiée')];
        $pos = match ($submission->stage) {
            'received' => 0, 'in_review' => 1, 'revisions' => 2, 'accepted', 'rejected' => 3, 'published' => 4, default => null,
        };
        $stopped = in_array($submission->stage, ['rejected', 'withdrawn'], true);
    @endphp
    <p><a href="{{ route('espace.submissions.index') }}">&larr; @lang('Mes soumissions')</a></p>
    <p><span class="tg-sb-mat">{{ $submission->matricule }}</span> <span class="tg-st tg-st-{{ $submission->stageColor() }}">{{ $submission->stageLabel() }}</span></p>
    <h1>{{ $submission->title }}</h1>

    @if ($submission->stage === 'withdrawn')
        <p class="tg-ad-empty">@lang('Cette soumission a été retirée.')</p>
    @else
        <ol class="tg-sb-bar" aria-label="@lang('Progression')">
            @foreach (array_values($flow) as $i => $label)
                @php
                    $label = $i === 3 && $submission->stage === 'rejected' ? __('Refusée') : ($i === 3 && $submission->stage === 'accepted' ? __('Acceptée') : $label);
                    $cls = $pos === null ? '' : ($i < $pos ? 'is-done' : ($i === $pos ? ($submission->stage === 'rejected' ? 'is-stop' : 'is-current') : ''));
                @endphp
                <li class="{{ $cls }}" @if ($i === $pos) aria-current="step" @endif>{{ $label }}</li>
            @endforeach
        </ol>
    @endif

    @if ($submission->stage === 'revisions')
        <div class="tg-wf-banner" role="status">
            <h2>@lang('Action attendue : révisions demandées')</h2>
            @if ($submission->revision_due_at)<p>@lang('Date limite :') <b>{{ $submission->revision_due_at->translatedFormat('j F Y') }}</b>.</p>@endif
            @if ($decision && ! empty($decision->data['message']))<p class="tg-wf-text">{{ $decision->data['message'] }}</p>@endif
            <p><a class="tg-btn tg-btn-primary" href="{{ route('espace.submissions.revise', $submission) }}">@lang('Déposer la version révisée')</a></p>
        </div>
    @elseif (in_array($submission->stage, ['accepted', 'rejected'], true) && $decision && ! empty($decision->data['message']))
        <section class="tg-sb-card" aria-labelledby="sb-dec">
            <h2 id="sb-dec">@lang('Message de la rédaction')</h2>
            <p class="tg-wf-text">{{ $decision->data['message'] }}</p>
        </section>
    @endif

    <section class="tg-sb-card" aria-labelledby="sb-meta">
        <h2 id="sb-meta">@lang('Informations')</h2>
        <dl class="tg-sb-dl">
            <dt>@lang('Titre en anglais')</dt><dd>{{ $submission->title_en }}</dd>
            <dt>@lang('Type')</dt><dd>{{ __(\App\Models\Submission::ARTICLE_TYPES[$submission->article_type] ?? '-') }}</dd>
            <dt>@lang('Discipline')</dt><dd>{{ $submission->discipline?->name ?? '-' }}</dd>
            <dt>@lang('Langue')</dt><dd>{{ __(\App\Models\Submission::languages()[$submission->language] ?? '-') }}</dd>
            <dt>@lang('Appel visé')</dt><dd>{{ $submission->call?->title ?? __('Aucun (varia)') }}</dd>
            <dt>@lang('Envoyée le')</dt><dd>{{ $submission->submitted_at?->translatedFormat('j F Y') }}</dd>
            <dt>@lang('Auteurs')</dt><dd>{{ $submission->author->fullName() }}@foreach ($submission->coauthors ?? [] as $c), {{ $c['name'] }}@endforeach</dd>
            <dt>@lang('Résumé')</dt><dd>{{ $submission->abstract }}</dd>
            <dt>@lang('Abstract')</dt><dd>{{ $submission->abstract_en }}</dd>
            <dt>@lang('Mots-clés')</dt><dd>{{ $submission->keywords }} / {{ $submission->keywords_en }}</dd>
        </dl>
    </section>

    <section class="tg-sb-card" aria-labelledby="sb-files">
        <h2 id="sb-files">@lang('Fichiers déposés')</h2>
        @include('v2.pages.espace.submissions.partials-filelist', ['files' => $submission->files])
        @if ($submission->files->isEmpty())<p class="tg-ad-empty">@lang('Aucun fichier.')</p>@endif
    </section>

    @if ($reviews->isNotEmpty())
        <section class="tg-sb-card" aria-labelledby="sb-rev">
            <h2 id="sb-rev">@lang('Avis des évaluateurs (anonymes)')</h2>
            @foreach ($reviews->groupBy('round') as $round => $group)
              @if ($reviews->pluck('round')->unique()->count() > 1)<h3>{{ __('Tour d\'évaluation :n', ['n' => $round]) }}</h3>@endif
              @foreach ($group as $r)
                <article class="tg-wf-reviewer">
                    <h3>{{ __($r['label']) }} : {{ $r['verdict'] }}</h3>
                    <p class="tg-wf-text">{{ $r['comment'] }}</p>
                </article>
              @endforeach
            @endforeach
        </section>
    @endif

    <section class="tg-sb-card" aria-labelledby="messages">
        <h2 id="messages">@lang('Messages avec la rédaction')</h2>
        @include('v2.pages.espace.partials.thread', [
            'messages' => $messages,
            'mine' => fn ($m) => $m->user_id === auth()->id(),
            'labeler' => fn ($m) => $m->user_id === auth()->id() ? __('Vous') : __('Rédaction'),
            'action' => route('espace.submissions.messages', $submission),
            'fieldId' => 'au-msg',
            'legend' => __('Votre message à la rédaction'),
            'closed' => $submission->stage === 'withdrawn',
        ])
    </section>

    <section class="tg-sb-card" aria-labelledby="sb-hist">
        <h2 id="sb-hist">@lang('Historique')</h2>
        @if ($events->isEmpty())
            <p class="tg-ad-empty">@lang('Aucun événement.')</p>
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
            <h2 id="sb-wd">@lang('Retirer la soumission')</h2>
            <p>@lang('Tant que la soumission est à l\'étape « Reçue », vous pouvez la retirer. Cette action est définitive.')</p>
            <details class="tg-ad-confirm">
                <summary class="tg-btn tg-btn-danger tg-btn-sm">@lang('Retirer cette soumission')</summary>
                <form method="post" action="{{ route('espace.submissions.withdraw', $submission) }}">@csrf
                    <p>{{ __('Confirmez-vous le retrait de « :title » ?', ['title' => $submission->title]) }}</p>
                    <button class="tg-btn tg-btn-danger tg-btn-sm" type="submit">@lang('Confirmer le retrait')</button>
                </form>
            </details>
        </section>
    @endif
@endsection
