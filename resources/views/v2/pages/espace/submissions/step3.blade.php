@extends('v2.espace')
@section('title', 'Soumission : fichiers - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
@endsection
@section('web-content')
    @php
        $byType = fn ($t) => $submission->files->where('type', $t);
        $mb = fn ($k) => round($limits[$k]['max_kb'] / 1024);
    @endphp
    <h1>Modifier la soumission</h1>
    <p class="tg-ad-lead">Étape 3 sur 4 : fichiers. Ils sont stockés de façon privée et ne sont accessibles qu'à vous et à la rédaction.</p>
    @include('v2.pages.espace.submissions.partials-stepper')

    <form method="post" action="{{ route('espace.submissions.save', [$submission, 3]) }}" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="tg-sb-card">
            <h2>Manuscrit anonymisé *</h2>
            <p class="tg-help">Sans nom d'auteur ni indice d'identification (y compris dans les propriétés du fichier). Formats : DOC, DOCX, PDF. {{ $mb('manuscript') }} Mo au maximum.</p>
            @include('v2.pages.espace.submissions.partials-filelist', ['files' => $byType('manuscript'), 'deletable' => true])
            <x-tg.field name="manuscript" type="file" :label="$byType('manuscript')->isEmpty() ? 'Manuscrit *' : 'Remplacer le manuscrit'" accept=".doc,.docx,.pdf" />
        </div>
        <div class="tg-sb-card">
            <h2>Page de titre (facultative)</h2>
            <p class="tg-help">Titre, noms et affiliations des auteurs, séparés du manuscrit. DOC, DOCX ou PDF, {{ $mb('title_page') }} Mo au maximum.</p>
            @include('v2.pages.espace.submissions.partials-filelist', ['files' => $byType('title_page'), 'deletable' => true])
            <x-tg.field name="title_page" type="file" label="Page de titre" accept=".doc,.docx,.pdf" />
        </div>
        <div class="tg-sb-card">
            <h2>Fichiers complémentaires (facultatifs)</h2>
            <p class="tg-help">Cinq fichiers au maximum, {{ $mb('supplementary') }} Mo chacun (PDF, DOC, DOCX, ODT, XLS, XLSX, CSV, ZIP, JPG, PNG).</p>
            @include('v2.pages.espace.submissions.partials-filelist', ['files' => $byType('supplementary'), 'deletable' => true])
            <div class="tg-field">
                <label class="tg-label" for="tg-supplementary">Ajouter des fichiers</label>
                <input class="tg-input" type="file" id="tg-supplementary" name="supplementary[]" multiple
                       @if ($errors->has('supplementary') || $errors->has('supplementary.*')) aria-invalid="true" aria-describedby="tg-supplementary-error" @endif>
                @if ($errors->has('supplementary') || $errors->has('supplementary.*'))
                    <p class="tg-error" id="tg-supplementary-error" role="alert">{{ $errors->first('supplementary') ?: $errors->first('supplementary.*') }}</p>
                @endif
            </div>
        </div>
        @include('v2.pages.espace.submissions.partials-nav')
    </form>
    {{-- Formulaires de suppression hors du formulaire principal (les boutons y sont rattachés par l'attribut form). --}}
    @foreach ($submission->files as $f)
        <form id="del-file-{{ $f->id }}" method="post" action="{{ route('espace.submissions.files.destroy', $f) }}">@csrf</form>
    @endforeach
@endsection
