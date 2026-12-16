@extends('v2.espace')
@section('title', 'Nouvelle soumission - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
@endsection
@section('web-content')
    <h1>{{ $submission->exists ? 'Modifier la soumission' : 'Nouvelle soumission' }}</h1>
    <p class="tg-ad-lead">Étape 1 sur 4 : informations sur l'article. Votre brouillon est enregistré à chaque étape.</p>
    @include('v2.pages.espace.submissions.partials-stepper')

    <form method="post" novalidate
          action="{{ $submission->exists ? route('espace.submissions.save', [$submission, 1]) : route('espace.submissions.store') }}">
        @csrf
        <div class="tg-sb-card">
            <h2>Appel et type</h2>
            <x-tg.field name="call_id" as="select" label="Appel à contributions visé (facultatif)" :value="$submission->call_id"
                :options="['' => 'Aucun (varia)'] + $calls->mapWithKeys(fn ($c) => [$c->id => $c->title])->all()" />
            <div class="tg-sb-row">
                <x-tg.field name="article_type" as="select" label="Type d'article *" :value="$submission->article_type" :options="$types" required />
                <x-tg.field name="language" as="select" label="Langue de l'article *" :value="$submission->language" :options="$languages" required />
            </div>
            <x-tg.field name="discipline_id" as="select" label="Discipline *" :value="$submission->discipline_id"
                :options="['' => 'Choisir une discipline'] + $disciplines->all()" required />
        </div>

        <div class="tg-sb-card">
            <h2>Titre, résumé et mots-clés</h2>
            <x-tg.field name="title" label="Titre en français *" :value="$submission->title" maxlength="255" required />
            <x-tg.field name="title_en" label="Titre en anglais *" :value="$submission->title_en" maxlength="255" required />
            <x-tg.field name="abstract" as="textarea" label="Résumé (français) *" :value="$submission->abstract" rows="7" maxlength="5000" required />
            <x-tg.field name="abstract_en" as="textarea" label="Abstract (anglais) *" :value="$submission->abstract_en" rows="7" maxlength="5000" required />
            <div class="tg-sb-row">
                <x-tg.field name="keywords" label="Mots-clés (français) *" :value="$submission->keywords" maxlength="255" required help="Cinq au maximum, séparés par des virgules." />
                <x-tg.field name="keywords_en" label="Keywords (anglais) *" :value="$submission->keywords_en" maxlength="255" required help="Five at most, separated by commas." />
            </div>
        </div>
        @include('v2.pages.espace.submissions.partials-nav')
    </form>
@endsection
