@extends('v2.pages.admin.base')
@section('title', ($submission->matricule ?? 'Soumission').' - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('admin-content')
    @php
        $stage = $submission->stage;
        $flow = ['received' => 'Reçue', 'in_review' => 'Évaluation', 'revisions' => 'Révisions', 'decision' => 'Décision', 'published' => 'Publiée'];
        $pos = match ($stage) { 'received' => 0, 'in_review' => 1, 'revisions' => 2, 'accepted', 'rejected' => 3, 'published' => 4, default => null };
        $level = in_array($stage, \App\Models\Submission::ACTIVE_STAGES, true) ? $submission->delayLevel() : 'ok';
        $dayFmt = 'j F Y';
    @endphp
    <p class="tg-ad-back"><a href="{{ route('admin.submissions.index') }}">&larr; Circuit éditorial</a></p>
    <p><span class="tg-sb-mat">{{ $submission->matricule }}</span> <span class="tg-st tg-st-{{ $submission->stageColor() }}">{{ $submission->stageLabel() }}</span>
        <span class="tg-wf-days is-{{ $level }}">depuis {{ $submission->daysInStage() }} jours</span></p>
    <h1>{{ $submission->title }}</h1>

    @if ($pos !== null)
        <ol class="tg-sb-bar" aria-label="Progression">
            @foreach (array_values($flow) as $i => $label)
                <li class="{{ $i < $pos ? 'is-done' : ($i === $pos ? ($stage === 'rejected' ? 'is-stop' : 'is-current') : '') }}" @if ($i === $pos) aria-current="step" @endif>{{ $i === 3 && $stage === 'rejected' ? 'Refusée' : ($i === 3 && $stage === 'accepted' ? 'Acceptée' : $label) }}</li>
            @endforeach
        </ol>
    @endif

    {{-- Actions d'étape --}}
    <section class="tg-wf-card" aria-labelledby="g-actions">
        <h2 id="g-actions">Actions</h2>
        @if ($stage === 'received')
            <form method="post" action="{{ route('admin.submissions.start-review', $submission) }}" class="tg-wf-inline">@csrf
                <button class="tg-btn tg-btn-primary" type="submit">Passer en évaluation</button>
            </form>
        @endif
        @if (\App\Support\SubmissionWorkflow::isFinal($stage))
            <p class="tg-ad-empty">Le dossier est clos ({{ $submission->stageLabel() }}).</p>
        @endif
        @if (\App\Support\SubmissionWorkflow::allows($stage, 'withdrawn'))
            <details class="tg-ad-confirm">
                <summary class="tg-btn tg-btn-danger tg-btn-sm">Retirer / clore le dossier</summary>
                <form method="post" action="{{ route('admin.submissions.withdraw', $submission) }}">@csrf
                    <div class="tg-field"><label class="tg-label" for="wd-reason">Motif (facultatif, interne)</label>
                        <textarea class="tg-input" id="wd-reason" name="reason" rows="2" maxlength="2000"></textarea></div>
                    <button class="tg-btn tg-btn-danger tg-btn-sm" type="submit">Confirmer le retrait</button>
                </form>
            </details>
        @endif
    </section>

    {{-- Décision --}}
    @if (in_array($stage, ['received', 'in_review', 'revisions'], true))
        <section class="tg-wf-card" aria-labelledby="g-decision">
            <h2 id="g-decision">Décision éditoriale</h2>
            @if ($canDecide)
                <form method="post" action="{{ route('admin.submissions.decide', $submission) }}">@csrf
                    <fieldset class="tg-radios">
                        <legend>Décision</legend>
                        @foreach (\App\Models\Submission::DECISIONS as $code => $label)
                            @continue($code === 'accept' && $stage === 'received')
                            <label><input type="radio" name="decision" value="{{ $code }}" required> {{ $label }}</label>
                        @endforeach
                    </fieldset>
                    <div class="tg-wf-grid">
                        <div class="tg-field"><label class="tg-label" for="dc-level">Si révisions : ampleur</label>
                            <select class="tg-input" id="dc-level" name="level"><option value="">-</option><option value="minor">Mineures</option><option value="major">Majeures</option></select></div>
                        <div class="tg-field"><label class="tg-label" for="dc-due">Si révisions : date limite</label>
                            <input class="tg-input" type="date" id="dc-due" name="due_at" min="{{ now()->addDay()->toDateString() }}">
                            <p class="tg-help">Par défaut : {{ config('tinga.workflow.revision_days') }} jours.</p></div>
                    </div>
                    <div class="tg-field"><label class="tg-label" for="dc-msg">Message motivé à l'auteur *</label>
                        <textarea class="tg-input" id="dc-msg" name="message" rows="6" maxlength="5000" required></textarea>
                        <p class="tg-help">Envoyé par courriel à l'auteur. Ne recopiez pas l'identité des évaluateurs.</p></div>
                    <button class="tg-btn tg-btn-primary" type="submit">Enregistrer la décision et informer l'auteur</button>
                </form>
            @else
                <p class="tg-ad-empty">La décision éditoriale est réservée à la rédaction en chef.</p>
            @endif
        </section>
    @endif

    {{-- Passage en article --}}
    @if ($stage === 'accepted')
        <section class="tg-wf-card" aria-labelledby="g-article">
            <h2 id="g-article">Publication</h2>
            @if ($submission->article_id)
                <p>Un article brouillon (non publié) a été préparé pour cette soumission (n° {{ $submission->article_id }}). <a href="{{ \Illuminate\Support\Facades\Route::has('admin.editor.edit') ? route('admin.editor.edit', $submission->article_id) : '#' }}">Ouvrir dans l'éditeur d'article</a></p>
            @else
                <form method="post" action="{{ route('admin.submissions.prepare-article', $submission) }}" class="tg-wf-inline">@csrf
                    <div class="tg-field"><label class="tg-label" for="pa-issue">Numéro de destination</label>
                        <select class="tg-input" id="pa-issue" name="issue_id" required>
                            <option value="">Choisir…</option>
                            @foreach ($issues as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                        </select></div>
                    <button class="tg-btn tg-btn-outline" type="submit">Préparer la publication</button>
                </form>
                <p class="tg-help">Crée un article brouillon, non publié, avec les métadonnées de la soumission. Rien n'est publié automatiquement.</p>
            @endif
        </section>
    @endif

    {{-- Métadonnées --}}
    <section class="tg-wf-card" aria-labelledby="g-meta">
        <h2 id="g-meta">Dossier</h2>
        <dl class="tg-sb-dl">
            <dt>Titre en anglais</dt><dd>{{ $submission->title_en }}</dd>
            <dt>Auteur correspondant</dt><dd>{{ $submission->author->fullName() }} ({{ $submission->author->email }})@if ($submission->author->institution), {{ $submission->author->institution }}@endif</dd>
            <dt>Co-auteurs</dt><dd>@forelse ($submission->coauthors ?? [] as $c){{ $c['name'] }}@if (! empty($c['institution'])) ({{ $c['institution'] }})@endif @if (! empty($c['email']))&lt;{{ $c['email'] }}&gt;@endif @if (! $loop->last)<br>@endif @empty - @endforelse</dd>
            <dt>Type</dt><dd>{{ \App\Models\Submission::ARTICLE_TYPES[$submission->article_type] ?? '-' }}</dd>
            <dt>Discipline</dt><dd>{{ $submission->discipline?->name ?? '-' }}</dd>
            <dt>Langue</dt><dd>{{ \App\Models\Submission::languages()[$submission->language] ?? '-' }}</dd>
            <dt>Appel visé</dt><dd>{{ $submission->call?->title ?? 'Aucun (varia)' }}</dd>
            <dt>Envoyée le</dt><dd>{{ $submission->submitted_at?->translatedFormat($dayFmt) }}</dd>
            @if ($submission->revision_due_at)<dt>Révision attendue avant le</dt><dd>{{ $submission->revision_due_at->translatedFormat($dayFmt) }}</dd>@endif
            <dt>Résumé</dt><dd>{{ $submission->abstract }}</dd>
            <dt>Abstract</dt><dd>{{ $submission->abstract_en }}</dd>
            <dt>Mots-clés</dt><dd>{{ $submission->keywords }} / {{ $submission->keywords_en }}</dd>
            @if (! empty($submission->declarations))
                <dt>Conflits d'intérêts</dt><dd>{{ ($submission->declarations['conflict'] ?? null) === 'yes' ? ($submission->declarations['conflict_text'] ?? 'Oui') : 'Aucun déclaré' }}</dd>
                <dt>Financement</dt><dd>{{ $submission->declarations['funding'] ?? '-' }}</dd>
            @endif
        </dl>
    </section>

    <section class="tg-wf-card" aria-labelledby="g-files">
        <h2 id="g-files">Fichiers (toutes versions)</h2>
        @if ($files->isEmpty())
            <p class="tg-ad-empty">Aucun fichier.</p>
        @else
            <ul class="tg-sb-files">
                @foreach ($files as $f)
                    <li><a href="{{ route('espace.submissions.files.download', $f) }}">{{ $f->original_name }}</a>
                        <small>{{ \App\Models\SubmissionFile::TYPES[$f->type] ?? $f->type }} · {{ $f->versionLabel() ?? "version ".$f->version }} · {{ $f->sizeLabel() }} · {{ $f->created_at->translatedFormat($dayFmt) }}</small></li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Évaluateurs --}}
    <section class="tg-wf-card" aria-labelledby="g-reviewers">
        <h2 id="g-reviewers">Évaluateurs</h2>
        <p class="tg-help">Tour d'évaluation en cours : {{ $round }}. Un évaluateur d'un tour précédent peut être réinvité au tour en cours.</p>
        @forelse ($assignments as $a)
            @php $r = $a->review; $done = $r?->submitted_at; @endphp
            <article class="tg-wf-reviewer" id="evaluation-{{ $a->id }}">
                <header>
                    <h3>{{ $a->reviewer->fullName() }} <small>{{ $a->reviewer->email }} · tour {{ $a->round }}</small></h3>
                    <span><span class="tg-st tg-st-{{ ['done' => 'green', 'accepted' => 'blue', 'declined' => 'red', 'reminded' => 'orange'][$a->status] ?? 'amber' }}">{{ $a->statusLabel() }}</span>
                        @if ($a->isLate())<span class="tg-wf-days is-late">En retard</span>@endif</span>
                </header>
                <p>Échéance : {{ $a->due_at?->translatedFormat($dayFmt) ?? '-' }}@if ($a->reminded_at) · relancé le {{ $a->reminded_at->translatedFormat($dayFmt) }}@endif</p>

                @if ($done)
                    <div class="tg-wf-report">
                        <h4>Rapport rendu le {{ $r->submitted_at->translatedFormat($dayFmt) }} : {{ \App\Models\Review::VERDICTS[$r->verdict] ?? '' }}, {{ $r->score }}/20</h4>
                        <ul>@foreach (\App\Models\Review::CRITERIA as $k => $label)<li>{{ $label }} : {{ $r->grid[$k] ?? '-' }}/5</li>@endforeach</ul>
                        <h4>Commentaires pour l'auteur</h4><p class="tg-wf-text">{{ $r->comment_author }}</p>
                        <h4>Commentaires confidentiels pour la rédaction</h4><p class="tg-wf-text">{{ $r->comment_confidential ?: '-' }}</p>
                    </div>
                @elseif ($r)
                    <p><small>Brouillon de rapport en cours (non envoyé).</small></p>
                @endif

                @unless (in_array($a->status, ['done', 'declined'], true))
                    <div class="tg-wf-inline">
                        @if ($stage === 'in_review')
                            <form method="post" action="{{ route('admin.submissions.reviewers.remind', $a) }}">@csrf<button class="tg-btn tg-btn-outline tg-btn-sm" type="submit">Relancer</button></form>
                        @endif
                        <form method="post" action="{{ route('admin.submissions.reviewers.due', $a) }}" class="tg-wf-inline">@csrf
                            <div class="tg-field"><label class="tg-label" for="due-{{ $a->id }}">Nouvelle échéance</label>
                                <input class="tg-input" type="date" id="due-{{ $a->id }}" name="due_at" min="{{ now()->toDateString() }}" required></div>
                            <button class="tg-btn tg-btn-outline tg-btn-sm" type="submit">Modifier</button>
                        </form>
                    </div>
                @endunless
                @unless ($done)
                    <details class="tg-ad-confirm">
                        <summary class="tg-btn tg-btn-danger tg-btn-sm">Retirer cet évaluateur</summary>
                        <form method="post" action="{{ route('admin.submissions.reviewers.remove', $a) }}">@csrf
                            <p>Retirer {{ $a->reviewer->fullName() }} du dossier ?</p>
                            <button class="tg-btn tg-btn-danger tg-btn-sm" type="submit">Confirmer le retrait</button>
                        </form>
                    </details>
                @endunless

                <h3>Échanges avec l'évaluateur <small>(jamais visibles de l'auteur)</small></h3>
                @include('v2.pages.espace.partials.thread', [
                    'messages' => $reviewerMessages[$a->id] ?? collect(),
                    'labeler' => fn ($m) => $m->user_id === $a->reviewer_id ? 'Évaluateur' : ($m->user?->fullName() ?? 'Rédaction'),
                    'action' => route('admin.submissions.reviewers.messages', $a),
                    'fieldId' => 'rm-'.$a->id,
                    'legend' => 'Message à l\'évaluateur',
                ])
            </article>
        @empty
            <p class="tg-ad-empty">Aucun évaluateur assigné.</p>
        @endforelse

        @if ($stage === 'in_review')
            <h3>Assigner un évaluateur</h3>
            <form method="post" action="{{ route('admin.submissions.reviewers.assign', $submission) }}" class="tg-wf-inline">@csrf
                <div class="tg-field"><label class="tg-label" for="as-reviewer">Évaluateur</label>
                    <select class="tg-input" id="as-reviewer" name="reviewer_id" required>
                        <option value="">Choisir…</option>
                        @foreach ($candidates as $c)
                            <option value="{{ $c->id }}">{{ $c->fullName() }} ({{ $c->load_count }} en cours)</option>
                        @endforeach
                    </select></div>
                <div class="tg-field"><label class="tg-label" for="as-due">Échéance</label>
                    <input class="tg-input" type="date" id="as-due" name="due_at" min="{{ now()->toDateString() }}"></div>
                <button class="tg-btn tg-btn-primary tg-btn-sm" type="submit">Inviter</button>
            </form>
            <p class="tg-help">Échéance par défaut : {{ config('tinga.workflow.review_days') }} jours. Seuls les comptes évaluateurs actifs sont proposés.</p>

            <details class="tg-ad-confirm">
                <summary class="tg-btn tg-btn-outline tg-btn-sm">Inviter un nouvel évaluateur</summary>
                <form method="post" action="{{ route('admin.submissions.reviewers.invite', $submission) }}">@csrf
                    <div class="tg-wf-grid">
                        <div class="tg-field"><label class="tg-label" for="iv-first">Prénom</label><input class="tg-input" id="iv-first" name="firstname" maxlength="100" required></div>
                        <div class="tg-field"><label class="tg-label" for="iv-last">Nom</label><input class="tg-input" id="iv-last" name="lastname" maxlength="100" required></div>
                        <div class="tg-field"><label class="tg-label" for="iv-email">Adresse électronique</label><input class="tg-input" type="email" id="iv-email" name="email" maxlength="190" required></div>
                        <div class="tg-field"><label class="tg-label" for="iv-due">Échéance</label><input class="tg-input" type="date" id="iv-due" name="due_at" min="{{ now()->toDateString() }}"></div>
                    </div>
                    <button class="tg-btn tg-btn-primary tg-btn-sm" type="submit">Créer le compte invité et assigner</button>
                </form>
            </details>
        @endif
    </section>

    {{-- Messages avec l'auteur --}}
    <section class="tg-wf-card" aria-labelledby="messages-auteur">
        <h2 id="messages-auteur">Messages avec l'auteur</h2>
        @include('v2.pages.espace.partials.thread', [
            'messages' => $authorMessages,
            'labeler' => fn ($m) => $m->user_id === $submission->user_id ? 'Auteur' : ($m->user?->fullName() ?? 'Rédaction'),
            'action' => route('admin.submissions.messages', $submission),
            'fieldId' => 'am-text',
            'legend' => 'Message à l\'auteur',
        ])
    </section>

    {{-- Journal interne complet --}}
    <section class="tg-wf-card" aria-labelledby="g-journal">
        <h2 id="g-journal">Journal éditorial (interne)</h2>
        <ul class="tg-sb-files">
            @foreach ($events as $e)
                <li><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->translatedFormat('j F Y, H:i') }}</time>
                    {{ $e->text }} @if ($e->user)<small>({{ $e->user->fullName() }})</small>@endif
                    @if (! in_array($e->type, \App\Models\SubmissionEvent::AUTHOR_VISIBLE, true))<small>[interne]</small>@endif
                    @if ($e->type === 'decision' && ! empty($e->data['message']))<br><span class="tg-wf-text">{{ $e->data['message'] }}</span>@endif
                    @if ($e->type === 'revisions_submitted' && ! empty($e->data['response_text']))<br><span class="tg-wf-text">Réponse de l'auteur : {{ $e->data['response_text'] }}</span>@endif
                    @if ($e->type === 'reviewer_responded' && ! empty($e->data['reason']))<br><span class="tg-wf-text">Motif : {{ $e->data['reason'] }}</span>@endif
                </li>
            @endforeach
        </ul>
    </section>
@endsection
