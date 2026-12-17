@extends('v2.espace')
@section('title', 'Évaluation '.$submission->matricule.' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    {{-- DOUBLE AVEUGLE : cette page n'affiche aucune donnée d'identité de l'auteur (ni auteur, co-auteurs, courriels, institution). --}}
    @php
        $locked = $review?->submitted_at !== null;
        $d = old() ? old() : ($review ? ['verdict' => $review->verdict, 'comment_author' => $review->comment_author, 'comment_confidential' => $review->comment_confidential, 'grid' => $review->grid ?? []] : []);
    @endphp
    <p><a href="{{ route('espace.reviews.index') }}">&larr; @lang('Mes évaluations')</a></p>
    <p><span class="tg-sb-mat">{{ $submission->matricule }}</span> <span class="tg-st tg-st-blue">{{ $assignment->statusLabel() }}</span></p>
    <h1>{{ $submission->title }}</h1>
    <p class="tg-ad-lead">{{ __('Échéance : :date', ['date' => $assignment->due_at?->translatedFormat('j F Y') ?? __('non fixée')]) }}@if ($assignment->isLate()) <span class="tg-wf-days is-late">@lang('(en retard)')</span>@endif</p>

    @unless ($assignment->submissionOpen())
        <p class="tg-wf-banner" role="status">@lang('Ce dossier n\'est plus en évaluation : les actions sont fermées.')</p>
    @endunless

    <section class="tg-wf-card" aria-labelledby="rv-meta">
        <h2 id="rv-meta">@lang('Article à évaluer')</h2>
        <dl class="tg-sb-dl">
            <dt>@lang('Titre en anglais')</dt><dd>{{ $submission->title_en }}</dd>
            <dt>@lang('Type')</dt><dd>{{ __(\App\Models\Submission::ARTICLE_TYPES[$submission->article_type] ?? '-') }}</dd>
            <dt>@lang('Discipline')</dt><dd>{{ $submission->discipline?->name ?? '-' }}</dd>
            <dt>@lang('Langue')</dt><dd>{{ __(\App\Models\Submission::languages()[$submission->language] ?? '-') }}</dd>
            <dt>@lang('Résumé')</dt><dd>{{ $submission->abstract }}</dd>
            <dt>@lang('Abstract')</dt><dd>{{ $submission->abstract_en }}</dd>
            <dt>@lang('Mots-clés')</dt><dd>{{ $submission->keywords }} / {{ $submission->keywords_en }}</dd>
        </dl>
    </section>

    @if ($submission->stage === 'withdrawn')
        <p class="tg-ad-lead" role="status">@lang('Ce dossier a été retiré : vous n\'avez plus à l\'évaluer.')</p>
    @endif

    @if ($assignment->isAwaitingResponse() && $assignment->submissionOpen())
        <section class="tg-wf-card" aria-labelledby="rv-answer">
            <h2 id="rv-answer">@lang('Votre réponse à l\'invitation')</h2>
            <form method="post" action="{{ route('espace.reviews.respond', $assignment) }}">@csrf
                <fieldset class="tg-radios">
                    <legend>@lang('Acceptez-vous d\'évaluer cet article ?')</legend>
                    <label><input type="radio" name="answer" value="accept" required> @lang('J\'accepte')</label>
                    <label><input type="radio" name="answer" value="decline"> @lang('Je décline')</label>
                </fieldset>
                <div class="tg-field"><label class="tg-label" for="rv-reason">@lang('Motif du refus (obligatoire si vous déclinez)')</label>
                    <textarea class="tg-input" id="rv-reason" name="reason" rows="3" maxlength="2000"></textarea></div>
                <button class="tg-btn tg-btn-primary" type="submit">@lang('Envoyer ma réponse')</button>
            </form>
        </section>
    @endif

    @if ($assignment->round > 1)
        <p class="tg-wf-banner" role="status">{{ __('Tour d\'évaluation :n : relisez la version révisée du manuscrit.', ['n' => $assignment->round]) }}</p>
        @if ($previous = $assignment->previousReview())
            <section class="tg-wf-card" aria-labelledby="rv-prev">
                <h2 id="rv-prev">@lang('Votre rapport précédent')</h2>
                <p class="tg-help">{{ __('Rapport envoyé le :date : :verdict, :score/20.', ['date' => $previous->submitted_at->translatedFormat('j F Y'), 'verdict' => __(\App\Models\Review::VERDICTS[$previous->verdict] ?? ''), 'score' => $previous->score]) }}</p>
                <h3>@lang('Commentaires pour l\'auteur')</h3><p class="tg-wf-text">{{ $previous->comment_author }}</p>
            </section>
        @endif
    @endif

    @if ($assignment->canViewManuscript())
        <section class="tg-wf-card" aria-labelledby="rv-files">
            <h2 id="rv-files">@lang('Manuscrit anonymisé')</h2>
            <ul class="tg-sb-files">
                @foreach ($manuscripts as $f)
                    <li><a href="{{ route('espace.reviews.manuscript', [$assignment, $f]) }}">{{ __('Manuscrit anonymisé, version :version', ['version' => $f->version]) }}</a> <small>{{ $f->sizeLabel() }}</small></li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($assignment->canReview() || $locked)
        <section class="tg-wf-card" aria-labelledby="rv-form">
            <h2 id="rv-form">@lang('Rapport d\'évaluation')</h2>
            @if ($locked)
                <p class="tg-help">{{ __('Rapport envoyé le :date : :verdict, :score/20.', ['date' => $review->submitted_at->translatedFormat('j F Y'), 'verdict' => __(\App\Models\Review::VERDICTS[$review->verdict] ?? ''), 'score' => $review->score]) }}</p>
            @else
                <p class="tg-help">@lang('Ne mentionnez pas votre identité dans vos commentaires. Enregistrez un brouillon, puis envoyez : l\'envoi est définitif.')</p>
            @endif
            <form method="post" action="{{ route('espace.reviews.save', $assignment) }}" novalidate>@csrf
                <h3>@lang('Grille d\'évaluation (1 = insuffisant, 5 = excellent)')</h3>
                @foreach (\App\Models\Review::CRITERIA as $key => $label)
                    <fieldset class="tg-wf-grade">
                        <legend>{{ __($label) }}</legend>
                        @foreach (range(1, 5) as $n)
                            <label><input type="radio" name="grid[{{ $key }}]" value="{{ $n }}" @checked((int) ($d['grid'][$key] ?? 0) === $n) @disabled($locked)> {{ $n }}</label>
                        @endforeach
                    </fieldset>
                @endforeach

                <div class="tg-field"><label class="tg-label" for="rv-verdict">@lang('Recommandation')</label>
                    <select class="tg-input" id="rv-verdict" name="verdict" @disabled($locked)>
                        <option value="">@lang('Choisir…')</option>
                        @foreach (\App\Models\Review::VERDICTS as $code => $label)
                            <option value="{{ $code }}" @selected(($d['verdict'] ?? null) === $code)>{{ __($label) }}</option>
                        @endforeach
                    </select></div>
                <div class="tg-field"><label class="tg-label" for="rv-ca">@lang('Commentaires pour l\'auteur')</label>
                    <textarea class="tg-input" id="rv-ca" name="comment_author" rows="8" maxlength="10000" @disabled($locked)>{{ $d['comment_author'] ?? '' }}</textarea></div>
                <div class="tg-field"><label class="tg-label" for="rv-cc">@lang('Commentaires confidentiels pour la rédaction')</label>
                    <textarea class="tg-input" id="rv-cc" name="comment_confidential" rows="4" maxlength="10000" @disabled($locked)>{{ $d['comment_confidential'] ?? '' }}</textarea>
                    <p class="tg-help">@lang('Jamais communiqués à l\'auteur.')</p></div>
                @unless ($locked)
                    <div class="tg-wf-inline">
                        <button class="tg-btn tg-btn-outline" type="submit" name="action" value="draft" formnovalidate>@lang('Enregistrer le brouillon')</button>
                        <button class="tg-btn tg-btn-primary" type="submit" name="action" value="submit">@lang('Envoyer le rapport (définitif)')</button>
                    </div>
                @endunless
            </form>
        </section>
    @endif

    @if ($assignment->status !== 'declined')
        <section class="tg-wf-card" aria-labelledby="messages">
            <h2 id="messages">@lang('Échanges avec la rédaction')</h2>
            @include('v2.pages.espace.partials.thread', [
                'messages' => $messages,
                'mine' => fn ($m) => $m->user_id === auth()->id(),
                'labeler' => fn ($m) => $m->user_id === auth()->id() ? __('Vous') : __('Rédaction'),
                'action' => route('espace.reviews.messages', $assignment),
                'fieldId' => 'rv-msg',
                'legend' => __('Message à la rédaction'),
                'closed' => $submission->stage === 'withdrawn',
            ])
        </section>
    @endif
@endsection
