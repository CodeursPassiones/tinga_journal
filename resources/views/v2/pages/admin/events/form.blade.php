@extends('v2.pages.admin.base')
@php
    use App\Support\EventPresenter as P;
    $isNew = ! $event->exists;
    $startVal = old('starts_at', $event->starts_at?->format('Y-m-d'));
    $endDefault = $event->ends_at && $event->starts_at && ! $event->ends_at->isSameDay($event->starts_at) ? $event->ends_at->format('Y-m-d') : '';
    $endVal = old('ends_at', $endDefault);
    $speakers = old('speakers', $event->speakers->map(fn ($s) => ['name' => $s->name, 'institution' => $s->institution, 'role' => $s->role])->all());
    if (empty($speakers)) { $speakers = [['name' => '', 'institution' => '', 'role' => '']]; }
    $attachments = old('attachments', $event->attachments->map(fn ($a) => ['id' => $a->id, 'label' => $a->label])->all());
    $attachments = array_values($attachments);
    $filesById = $event->attachments->keyBy('id');
    $attachments[] = ['id' => null, 'label' => ''];
    $field = fn ($name, $default = null) => old($name, $event->{$name} ?? $default);
@endphp
@section('title', ($isNew ? 'Nouvel événement' : 'Modifier l\'événement') . ' - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/events.css') }}">
@endsection
@section('admin-content')
    <div class="ev-ad-head">
        <h1>{{ $isNew ? 'Nouvel événement' : 'Modifier l\'événement' }}</h1>
        <a href="{{ route('admin.events.index') }}">Retour à la liste</a>
    </div>
    @if (session('status'))
        <div class="ev-ad-flash" role="status">{{ session('status') }}</div>
    @endif
    <p class="tg-ad-lead">Tous ces champs s'affichent sur la page publique de l'événement. Les textes acceptent le Markdown simple (**gras**, *italique*, listes, liens).</p>

    <form class="ev-form" method="POST" enctype="multipart/form-data"
        action="{{ $isNew ? route('admin.events.store') : route('admin.events.update', $event) }}">
        @csrf

        <fieldset>
            <legend>Présentation</legend>
            <div class="tg-field">
                <label class="tg-label" for="ev-title">Titre <span class="tg-req" aria-hidden="true">*</span></label>
                <input class="tg-input" type="text" id="ev-title" name="title" value="{{ $field('title') }}" required maxlength="255">
            </div>
            <div class="tg-field">
                <label class="tg-label" for="ev-type">Type <span class="tg-req" aria-hidden="true">*</span></label>
                <select class="tg-input" id="ev-type" name="type" required>
                    @foreach (P::TYPES as $t)
                        <option value="{{ $t }}" @selected($field('type', P::TYPES[0]) === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="ev-desc">Description (Markdown)</label>
                <textarea class="tg-input" id="ev-desc" name="description" rows="8">{{ $field('description') }}</textarea>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="ev-note">Note de publication (facultatif)</label>
                <input class="tg-input" type="text" id="ev-note" name="publication_note" value="{{ $field('publication_note') }}" placeholder="Ex. : actes publiés dans un numéro de la revue">
            </div>
            <div class="tg-field">
                <label class="tg-label" for="ev-image">Visuel de l'événement</label>
                @if ($event->image_path)
                    <img class="ev-current-img" src="{{ P::fileUrl($event->image_path) }}" alt="Visuel actuel">
                    <label class="ev-check"><input type="checkbox" name="remove_image" value="1"> Retirer le visuel actuel</label>
                @endif
                <input class="tg-input" type="file" id="ev-image" name="image" accept="image/jpeg,image/png,image/webp" aria-describedby="ev-image-help">
                <p class="ev-hint" id="ev-image-help">Affiche ou photo, 1600 × 600 px recommandé. JPG, PNG ou WebP, 4 Mo max.</p>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="ev-credit">Crédit du visuel</label>
                <input class="tg-input" type="text" id="ev-credit" name="image_credit" value="{{ $field('image_credit') }}">
            </div>
        </fieldset>

        <fieldset>
            <legend>Informations pratiques</legend>
            <div class="ev-pair">
                <div class="tg-field">
                    <label class="tg-label" for="ev-start">Date de début <span class="tg-req" aria-hidden="true">*</span></label>
                    <input class="tg-input" type="date" id="ev-start" name="starts_at" value="{{ $startVal }}" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="ev-end">Date de fin</label>
                    <input class="tg-input" type="date" id="ev-end" name="ends_at" value="{{ $endVal }}">
                </div>
            </div>
            <div class="ev-pair">
                <div class="tg-field">
                    <label class="tg-label" for="ev-schedule">Horaires</label>
                    <input class="tg-input" type="text" id="ev-schedule" name="schedule" value="{{ $field('schedule') }}" placeholder="9h - 17h">
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="ev-location">Lieu</label>
                    <input class="tg-input" type="text" id="ev-location" name="location" value="{{ $field('location') }}" placeholder="Amphithéâtre A, Université de Kara">
                </div>
            </div>
            <div class="ev-pair">
                <div class="tg-field">
                    <label class="tg-label" for="ev-entry">Entrée</label>
                    <input class="tg-input" type="text" id="ev-entry" name="entry" value="{{ $field('entry') }}" placeholder="Libre, inscription requise">
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="ev-contact">Contact</label>
                    <input class="tg-input" type="text" id="ev-contact" name="contact" value="{{ $field('contact') }}" aria-describedby="ev-contact-help">
                </div>
            </div>
            <p class="ev-hint" id="ev-contact-help">Sans contact, le courriel de la revue est affiché.</p>
            <div class="tg-field">
                <label class="tg-label" for="ev-reg">Lien d'inscription</label>
                <input class="tg-input" type="url" id="ev-reg" name="registration_url" value="{{ $field('registration_url') }}" placeholder="https://">
            </div>
            <div class="tg-field">
                <label class="tg-label" for="ev-status">Statut <span class="tg-req" aria-hidden="true">*</span></label>
                <select class="tg-input" id="ev-status" name="status" required>
                    <option value="draft" @selected($field('status', 'draft') === 'draft')>Brouillon</option>
                    <option value="published" @selected($field('status', 'draft') === 'published')>Publié</option>
                </select>
            </div>
        </fieldset>

        <fieldset class="ev-wide" data-repeat="speakers">
            <legend>Intervenant·e·s</legend>
            <ul class="ev-rows" data-rows>
                @foreach ($speakers as $i => $sp)
                    @include('v2.pages.admin.events.speaker-row', ['i' => $i, 'sp' => $sp])
                @endforeach
            </ul>
            <button type="button" class="tg-btn tg-btn-outline tg-btn-sm ev-js-only" data-add>Ajouter un intervenant</button>
            <template data-template>@include('v2.pages.admin.events.speaker-row', ['i' => '__i__', 'sp' => ['name' => '', 'institution' => '', 'role' => '']])</template>
        </fieldset>

        <fieldset class="ev-wide" data-repeat="attachments">
            <legend>Pièces jointes</legend>
            <p class="ev-hint">PDF, 10 Mo maximum par fichier (programme, appel à communications…). Une ligne vide est prévue pour ajouter un fichier.</p>
            <ul class="ev-rows" data-rows>
                @foreach ($attachments as $i => $at)
                    @include('v2.pages.admin.events.attachment-row', ['i' => $i, 'at' => $at, 'current' => $filesById->get($at['id'] ?? 0)])
                @endforeach
            </ul>
            <button type="button" class="tg-btn tg-btn-outline tg-btn-sm ev-js-only" data-add>Ajouter une pièce jointe</button>
            <template data-template>@include('v2.pages.admin.events.attachment-row', ['i' => '__i__', 'at' => ['id' => null, 'label' => ''], 'current' => null])</template>
        </fieldset>

        <div class="ev-actions">
            <a class="tg-btn tg-btn-outline" href="{{ route('admin.events.index') }}">Annuler</a>
            <button type="submit" class="tg-btn tg-btn-primary">Enregistrer l'événement</button>
        </div>
    </form>

    @unless ($isNew)
        <form class="ev-danger" method="POST" action="{{ route('admin.events.destroy', $event) }}"
            onsubmit="return confirm('Supprimer définitivement cet événement, ses intervenants et ses fichiers ?');">
            @csrf
            <button type="submit" class="tg-btn tg-btn-danger">Supprimer cet événement</button>
        </form>
    @endunless
@endsection
@push('js')
    <script src="{{ asset('assets/js/v2/events.js') }}"></script>
@endpush
