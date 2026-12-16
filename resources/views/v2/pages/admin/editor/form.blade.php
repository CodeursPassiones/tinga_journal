@extends('v2.pages.admin.base')
@php
    $isNew = ! $article->exists;
    $userOptions = ['' => '— Nouveau co-auteur —'] + $users->mapWithKeys(fn ($u) => [$u->id => trim($u->lastname.' '.$u->firstname).($u->email ? ' ('.$u->email.')' : '')])->all();
    $authors[] = ['user_id' => null, 'firstname' => '', 'lastname' => '', 'email' => '', 'affiliation' => '', 'orcid' => '', 'order' => null];
    $issueOptions = ['' => 'Choisir un numéro…'] + $issues->mapWithKeys(fn ($i) => [$i->id => ($i->volume ? $i->volume->title.' · ' : '').$i->title.($i->status === 'draft' ? ' (brouillon)' : '')])->all();
    $disciplineOptions = ['' => '—'] + $disciplines->pluck('name', 'id')->all();
    $languageOptions = ['' => '—'] + $languages;
    $statusLabel = ['PUBLISHED' => 'Publié', 'DRAFT' => 'Brouillon', 'IN_REVIEW' => 'En relecture', 'ARCHIVED' => 'Archivé', 'SUBMITTED' => 'Soumis'][$article->status] ?? $article->status;
@endphp
@section('title', ($isNew ? 'Nouvel article' : 'Modifier l\'article') . ' - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/editor.css') }}">
@endsection
@section('admin-content')
    <h1>{{ $isNew ? 'Nouvel article' : 'Modifier l\'article' }}</h1>
    @include('v2.pages.admin.editor._nav')

    @unless ($isNew)
        <p>
            <span class="tg-ed-badge {{ $article->isPublished() ? 'is-ok' : '' }}">{{ $statusLabel }}</span>
            @if ($article->submission_id) <span class="tg-ed-badge">Issu de la soumission n° {{ $article->submission_id }}</span> @endif
            <a href="{{ route('admin.editor.preview', $article) }}">Aperçu</a>
            @if ($article->isPublished()) · <a href="{{ route('web.articles.show', $article->id) }}">Voir sur le site</a> @endif
        </p>
        @if ($missing)
            <p class="tg-help">Pour être publié avec son numéro, il manque : {{ implode(', ', $missing) }}.</p>
        @endif
    @endunless

    <form method="POST" enctype="multipart/form-data" novalidate
        action="{{ $isNew ? route('admin.editor.store') : route('admin.editor.update', $article) }}">
        @csrf
        {{-- Bouton par défaut (touche Entrée) : l'enregistrement, jamais une flèche. --}}
        <button type="submit" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px">Enregistrer</button>

        <section class="tg-ed-card" aria-labelledby="ed-meta">
            <h2 id="ed-meta">Métadonnées</h2>
            <x-tg.field name="title" label="Titre *" :value="$article->title" required maxlength="500" />
            <x-tg.field name="title_en" label="Titre en anglais" :value="$article->title_en" maxlength="500" />
            <x-tg.field name="abstract" label="Résumé" as="textarea" rows="6" :value="$article->abstract" />
            <x-tg.field name="en_abstract" label="Abstract (anglais)" as="textarea" rows="6" :value="$article->en_abstract" />
            <x-tg.field name="keywords" label="Mots-clés (séparés par des virgules)" :value="$article->keywords" maxlength="500" />
            <div class="tg-ed-grid">
                <x-tg.field name="discipline_id" label="Discipline" as="select" :options="$disciplineOptions" :value="$article->discipline_id" />
                <x-tg.field name="language" label="Langue" as="select" :options="$languageOptions" :value="$article->language" />
                <x-tg.field name="pages" label="Pages" :value="$article->pages" placeholder="12-34" maxlength="30" />
                <x-tg.field name="received_at" label="Reçu le" type="date" :value="$article->received_at?->format('Y-m-d')" />
                <x-tg.field name="accepted_at" label="Accepté le" type="date" :value="$article->accepted_at?->format('Y-m-d')" />
                <x-tg.field name="citation" label="Citation libre (facultatif)" :value="$article->citation" maxlength="2000" />
            </div>
            <x-tg.field name="references" label="Références" as="textarea" rows="8" :value="$article->references" />
            <x-tg.field name="body" label="Corps de l'article (facultatif, Markdown simple)" as="textarea" rows="12" :value="$article->body"
                help="Gras **ainsi**, italique *ainsi*, intertitres #, listes - , liens [texte](url). Le HTML saisi est supprimé." />
            @if ($article->doi)
                <p><strong>DOI :</strong> {{ $article->doi }} (attribué à la publication, non modifiable ici)</p>
            @endif
        </section>

        <section class="tg-ed-card" aria-labelledby="ed-issue">
            <h2 id="ed-issue">Numéro</h2>
            <div class="tg-ed-grid">
                <x-tg.field name="issue_id" label="Numéro de rattachement *" as="select" :options="$issueOptions" :value="$article->issue_id" required />
                <x-tg.field name="order_in_issue" label="Ordre dans le numéro" type="number" min="1" max="999" :value="$article->order_in_issue"
                    help="Laissez vide pour placer l'article en dernier." />
            </div>
        </section>

        <section class="tg-ed-card" aria-labelledby="ed-authors">
            <h2 id="ed-authors">Auteurs</h2>
            <p class="tg-help">Choisissez un compte existant ou saisissez un nouveau co-auteur (compte sans accès, aucun courriel envoyé). Ordre : champ numérique ou boutons. Une ligne vide est toujours prévue pour ajouter un auteur.</p>
            @foreach ($authors as $i => $a)
                @include('v2.pages.admin.editor._author-row', ['i' => $i, 'a' => $a, 'userOptions' => $userOptions])
            @endforeach
        </section>

        <section class="tg-ed-card" aria-labelledby="ed-pdf">
            <h2 id="ed-pdf">PDF de l'article</h2>
            @if ($pdf)
                <p>Fichier actuel : {{ $pdf->name }}. Il n'est téléchargeable par le public qu'une fois l'article publié.</p>
                <label class="tg-check"><input type="checkbox" name="remove_pdf" value="1"> Retirer ce PDF</label>
            @endif
            <div class="tg-field">
                <label class="tg-label" for="ed-pdf-file">{{ $pdf ? 'Remplacer par un autre PDF' : 'Ajouter un PDF' }}</label>
                <input class="tg-input" type="file" id="ed-pdf-file" name="pdf" accept="application/pdf,.pdf">
                <p class="tg-help">PDF, {{ intdiv(config('tinga.max_file_kb.article_pdf', 20480), 1024) }} Mo maximum.</p>
            </div>
        </section>

        <div class="tg-ed-actions">
            <button type="submit" class="tg-btn tg-btn-primary">Enregistrer</button>
            <a class="tg-btn tg-btn-outline" href="{{ route('admin.editor.index') }}">Retour à la liste</a>
        </div>
    </form>

    @if (! $isNew && $article->status === 'DRAFT')
        <form method="POST" action="{{ route('admin.editor.destroy', $article) }}" class="tg-ed-card tg-ed-danger"
            onsubmit="return confirm('Supprimer définitivement ce brouillon, ses fichiers et ses liens d\'auteurs ?');">
            @csrf
            <h2>Supprimer ce brouillon</h2>
            <label class="tg-check"><input type="checkbox" name="confirm" value="1" required> Je confirme la suppression de ce brouillon.</label>
            <div class="tg-ed-actions"><button type="submit" class="tg-btn tg-btn-danger">Supprimer le brouillon</button></div>
        </form>
    @endif
@endsection
