@extends('v2.espace')
@section('title', 'Version révisée '.$submission->matricule.' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    <p><a href="{{ route('espace.submissions.show', $submission) }}">&larr; {{ $submission->matricule }}</a></p>
    <h1>@lang('Déposer la version révisée')</h1>
    <p class="tg-ad-lead">{{ __('Version :n de « :title ». Les versions précédentes sont conservées.', ['n' => $nextVersion, 'title' => $submission->title]) }}</p>

    @if ($submission->revision_due_at)<p>@lang('Date limite :') <b>{{ $submission->revision_due_at->translatedFormat('j F Y') }}</b>.</p>@endif
    @if ($decisionMessage)
        <section class="tg-sb-card" aria-labelledby="rv-demande"><h2 id="rv-demande">@lang('Demande de la rédaction')</h2><p class="tg-wf-text">{{ $decisionMessage }}</p></section>
    @endif

    <form method="post" action="{{ route('espace.submissions.revise.store', $submission) }}" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="tg-sb-card">
            <h2>@lang('Métadonnées')</h2>
            <x-tg.field name="title" :label="__('Titre *')" :value="$submission->title" maxlength="255" />
            <x-tg.field name="title_en" :label="__('Titre en anglais *')" :value="$submission->title_en" maxlength="255" />
            <x-tg.field name="abstract" as="textarea" :label="__('Résumé *')" :value="$submission->abstract" rows="6" maxlength="5000" />
            <x-tg.field name="abstract_en" as="textarea" :label="__('Abstract *')" :value="$submission->abstract_en" rows="6" maxlength="5000" />
            <x-tg.field name="keywords" :label="__('Mots-clés (5 au maximum, séparés par des virgules) *')" :value="$submission->keywords" maxlength="255" />
            <x-tg.field name="keywords_en" :label="__('Keywords *')" :value="$submission->keywords_en" maxlength="255" />
            <x-tg.field name="discipline_id" as="select" :label="__('Discipline *')" :options="$disciplines" :value="$submission->discipline_id" />
        </div>
        <div class="tg-sb-card">
            <h2>@lang('Fichiers et réponse')</h2>
            <x-tg.field name="response_text" as="textarea" :label="__('Lettre de réponse aux évaluateurs et à la rédaction *')" rows="8" maxlength="10000" :help="__('Expliquez les modifications apportées, point par point.')" />
            <div class="tg-field">
                <label class="tg-label" for="tg-manuscript">{{ __('Manuscrit révisé anonymisé (DOC, DOCX ou PDF, :mb Mo) *', ['mb' => round($limits['manuscript']['max_kb'] / 1024)]) }}</label>
                <input type="file" id="tg-manuscript" name="manuscript" accept=".doc,.docx,.pdf" @error('manuscript') aria-invalid="true" aria-describedby="manuscript-error" @enderror>
                @error('manuscript')<p class="tg-error" id="manuscript-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="tg-field">
                <label class="tg-label" for="tg-letter">@lang('Lettre de réponse en fichier (facultatif : PDF, DOC, DOCX ou ODT)')</label>
                <input type="file" id="tg-letter" name="letter" accept=".pdf,.doc,.docx,.odt" @error('letter') aria-invalid="true" aria-describedby="letter-error" @enderror>
                @error('letter')<p class="tg-error" id="letter-error" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="tg-sb-nav"><button class="tg-btn tg-btn-primary" type="submit">@lang('Envoyer la version révisée')</button></div>
    </form>
@endsection
