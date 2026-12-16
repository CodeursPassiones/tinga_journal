@extends('v2.pages.admin.base')
@php
    $isNew = ! $issue->exists;
    $isPublished = $issue->status === 'published';
    $volumeOptions = ['' => 'Choisir un volume…'] + $volumes->mapWithKeys(fn ($v) => [$v->id => $v->title.($v->year ? ' ('.$v->year.')' : '')])->all();
    $candidateOptions = ['' => '— Aucun —'] + $candidates->mapWithKeys(fn ($a) => [$a->id => ($a->title ?: 'Sans titre').' — '.($a->issue?->title ?? '?')])->all();
    $isAdmin = auth()->user()->hasRole('admin');
@endphp
@section('title', ($isNew ? 'Créer un numéro' : 'Modifier le numéro') . ' - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/editor.css') }}">
@endsection
@section('admin-content')
    <h1>{{ $isNew ? 'Créer un numéro' : 'Modifier le numéro' }}</h1>
    @include('v2.pages.admin.editor._nav')

    @unless ($isNew)
        <p>
            <span class="tg-ed-badge {{ $isPublished ? 'is-ok' : '' }}">{{ $isPublished ? 'Publié' : 'Brouillon' }}</span>
            <a href="{{ route('admin.issues-v2.preview', $issue) }}">Aperçu de la page publique</a>
            @if ($isPublished) · <a href="{{ route('v2.issues.show', $issue->id) }}">Voir sur le site</a> @endif
            @if ($issue->doi) · DOI : {{ $issue->doi }} @endif
        </p>
    @endunless

    <form method="POST" enctype="multipart/form-data" novalidate
        action="{{ $isNew ? route('admin.issues-v2.store') : route('admin.issues-v2.update', $issue) }}">
        @csrf
        <button type="submit" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px">Enregistrer</button>

        <section class="tg-ed-card" aria-labelledby="is-meta">
            <h2 id="is-meta">Informations</h2>
            <div class="tg-ed-grid">
                <x-tg.field name="type" label="Type *" as="select" :options="$types" :value="$issue->type" />
                <x-tg.field name="volume_id" label="Volume *" as="select" :options="$volumeOptions" :value="$issue->volume_id" required />
                <x-tg.field name="number" label="Numéro" type="number" min="1" max="9999" :value="$issue->display_number" :help="$isNew ? 'Laissez vide pour une numérotation automatique.' : 'Affiché actuellement : N° '.\App\Support\IssueLabel::issueNumber($issue).'. Laissez vide pour ne pas le changer.'" />
                <x-tg.field name="title" label="Titre *" :value="$issue->title" required maxlength="255" />
                <x-tg.field name="publication_date" label="Date de parution" type="date" :value="$issue->publication_date ? substr((string) $issue->publication_date, 0, 10) : null" />
                <x-tg.field name="published_label" label="Libellé de parution (ex. Décembre 2025)" :value="$issue->published_label" maxlength="100" />
            </div>
            <x-tg.field name="director" label="Directeur ou directrice du numéro" :value="$issue->director" maxlength="255" />
            <x-tg.field name="description" label="Description" as="textarea" rows="6" :value="$issue->description" />
        </section>

        <section class="tg-ed-card" aria-labelledby="is-files">
            <h2 id="is-files">Couverture et PDF complet</h2>
            @if ($issue->cover_path)
                <p><img src="{{ \App\Support\PublicFile::url($issue->cover_path) }}" alt="Couverture actuelle" width="120"></p>
                <label class="tg-check"><input type="checkbox" name="remove_cover" value="1"> Retirer la couverture</label>
            @endif
            <div class="tg-field">
                <label class="tg-label" for="is-cover">Couverture (image 3:4)</label>
                <input class="tg-input" type="file" id="is-cover" name="cover" accept="image/jpeg,image/png,image/webp">
                <p class="tg-help">JPG, PNG ou WebP, {{ intdiv(config('tinga.max_file_kb.issue_cover', 4096), 1024) }} Mo maximum.</p>
            </div>
            @if ($issue->full_pdf_path)
                <p>PDF actuel{{ $issue->full_pdf_size ? ' ('.\App\Support\PublicFile::humanSize($issue->full_pdf_size).')' : '' }} : <a href="{{ \App\Support\PublicFile::url($issue->full_pdf_path) }}">télécharger</a></p>
                <label class="tg-check"><input type="checkbox" name="remove_full_pdf" value="1"> Retirer le PDF</label>
            @endif
            <div class="tg-field">
                <label class="tg-label" for="is-pdf">PDF du numéro complet</label>
                <input class="tg-input" type="file" id="is-pdf" name="full_pdf" accept="application/pdf,.pdf">
                <p class="tg-help">PDF, {{ intdiv(config('tinga.max_file_kb.issue_pdf', 61440), 1024) }} Mo maximum.</p>
            </div>
        </section>

        @unless ($isNew)
            <section class="tg-ed-card" aria-labelledby="is-toc">
                <h2 id="is-toc">Sommaire</h2>
                @if ($articles->isEmpty())
                    <p class="tg-ad-empty">Aucun article rattaché. <a href="{{ route('admin.editor.create', ['issue_id' => $issue->id]) }}">Créer un article</a> ou en rattacher un ci-dessous.</p>
                @else
                    <div class="tg-ad-tablewrap">
                    <table class="tg-ed-table">
                        <thead><tr><th scope="col">Ordre</th><th scope="col">Article</th><th scope="col">Statut</th><th scope="col">Déplacer</th></tr></thead>
                        <tbody>
                        @foreach ($articles as $i => $article)
                            <tr>
                                <td><input class="tg-input tg-ed-num" type="number" min="1" max="999" name="order[{{ $article->id }}]" value="{{ $i + 1 }}" aria-label="Ordre de {{ $article->title }}"></td>
                                <td><a href="{{ route('admin.editor.edit', $article) }}">{{ $article->title ?: 'Sans titre' }}</a></td>
                                <td>
                                    @if ($article->isPublished())
                                        <span class="tg-ed-badge is-ok">Publié</span>
                                    @elseif ($article->missing)
                                        <span class="tg-ed-badge is-warn">Incomplet : {{ implode(', ', $article->missing) }}</span>
                                    @else
                                        <span class="tg-ed-badge">Prêt</span>
                                    @endif
                                </td>
                                <td>
                                    <button type="submit" class="tg-btn tg-btn-outline tg-btn-sm" name="move" value="{{ $article->id }}:up" formnovalidate aria-label="Monter {{ $article->title }}">↑</button>
                                    <button type="submit" class="tg-btn tg-btn-outline tg-btn-sm" name="move" value="{{ $article->id }}:down" formnovalidate aria-label="Descendre {{ $article->title }}">↓</button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
</div>
                @endif
                <x-tg.field name="attach_article_id" label="Rattacher un article non publié (provenant d'un autre numéro)" as="select" :options="$candidateOptions" value="" />
            </section>
        @endunless

        <div class="tg-ed-actions">
            <button type="submit" class="tg-btn tg-btn-primary">{{ $isNew ? 'Enregistrer comme brouillon' : 'Enregistrer' }}</button>
            <a class="tg-btn tg-btn-outline" href="{{ route('admin.issues-v2.index') }}">Retour à la liste</a>
        </div>
    </form>

    @unless ($isNew)
        <section class="tg-ed-card" aria-labelledby="is-publish">
            <h2 id="is-publish">Publication</h2>
            @if ($isAdmin)
                @if ($isPublished)
                    <p>Le numéro est publié. Le repasser en brouillon masque ses articles publiés sans rien supprimer (DOI, dates et fichiers conservés).</p>
                    <form method="POST" action="{{ route('admin.issues-v2.unpublish', $issue) }}" onsubmit="return confirm('Repasser ce numéro en brouillon ?');">
                        @csrf
                        <label class="tg-check"><input type="checkbox" name="confirm" value="1" required> Je confirme la dépublication.</label>
                        <div class="tg-ed-actions"><button type="submit" class="tg-btn tg-btn-outline">Dépublier le numéro</button></div>
                    </form>
                @else
                    <p>Publier le numéro publie ses articles prêts, attribue les DOI manquants{{ $doiEnabled ? '' : ' (préfixe DOI non configuré : aucun DOI ne sera généré)' }}, passe les soumissions liées à « Publiée » et notifie les auteurs.</p>
                    <form method="POST" action="{{ route('admin.issues-v2.publish', $issue) }}" onsubmit="return confirm('Publier ce numéro et ses articles prêts ?');">
                        @csrf
                        <label class="tg-check"><input type="checkbox" name="confirm" value="1" required> Je confirme la publication de ce numéro.</label>
                        <div class="tg-ed-actions"><button type="submit" class="tg-btn tg-btn-primary">Publier le numéro</button></div>
                    </form>
                @endif
            @else
                <p class="tg-help">La publication d'un numéro est réservée à la rédaction en chef.</p>
            @endif
        </section>

        @if (! $isPublished && $articles->isEmpty())
            <form method="POST" action="{{ route('admin.issues-v2.destroy', $issue) }}" class="tg-ed-card tg-ed-danger"
                onsubmit="return confirm('Supprimer ce numéro vide ?');">
                @csrf
                <h2>Supprimer ce numéro</h2>
                <label class="tg-check"><input type="checkbox" name="confirm" value="1" required> Je confirme la suppression de ce numéro vide.</label>
                <div class="tg-ed-actions"><button type="submit" class="tg-btn tg-btn-danger">Supprimer le numéro</button></div>
            </form>
        @endif
    @endunless
@endsection
