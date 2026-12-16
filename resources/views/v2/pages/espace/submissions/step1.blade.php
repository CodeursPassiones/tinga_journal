@extends('v2.espace')
@section('title', __('Nouvelle soumission') . ' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
@endsection
@section('web-content')
    <h1>{{ $submission->exists ? __('Modifier la soumission') : __('Nouvelle soumission') }}</h1>
    <p class="tg-ad-lead">@lang('Étape 1 sur 4 : informations sur l\'article. Votre brouillon est enregistré à chaque étape.')</p>
    @include('v2.pages.espace.submissions.partials-stepper')

    <form method="post" novalidate
          action="{{ $submission->exists ? route('espace.submissions.save', [$submission, 1]) : route('espace.submissions.store') }}">
        @csrf
        <div class="tg-sb-card">
            <h2>@lang('Appel et type')</h2>
            <x-tg.field name="call_id" as="select" :label="__('Appel à contributions visé (facultatif)')" :value="$submission->call_id"
                :options="['' => __('Aucun (varia)')] + $calls->mapWithKeys(fn ($c) => [$c->id => $c->title])->all()" />
            <div class="tg-sb-row">
                <x-tg.field name="article_type" as="select" :label="__('Type d\'article *')" :value="$submission->article_type" :options="$types" required />
                <x-tg.field name="language" as="select" :label="__('Langue de l\'article *')" :value="$submission->language" :options="$languages" required />
            </div>
            <x-tg.field name="discipline_id" as="select" :label="__('Discipline *')" :value="$submission->discipline_id"
                :options="['' => __('Choisir une discipline')] + $disciplines->all()" required />
        </div>

        <div class="tg-sb-card">
            <h2>@lang('Titre, résumé et mots-clés')</h2>
            <x-tg.field name="title" :label="__('Titre en français *')" :value="$submission->title" maxlength="255" required />
            <x-tg.field name="title_en" :label="__('Titre en anglais *')" :value="$submission->title_en" maxlength="255" required />
            <x-tg.field name="abstract" as="textarea" :label="__('Résumé (français) *')" :value="$submission->abstract" rows="7" maxlength="5000" required />
            <x-tg.field name="abstract_en" as="textarea" :label="__('Abstract (anglais) *')" :value="$submission->abstract_en" rows="7" maxlength="5000" required />
            <div class="tg-sb-row">
                <x-tg.field name="keywords" :label="__('Mots-clés (français) *')" :value="$submission->keywords" maxlength="255" required :help="__('Cinq au maximum, séparés par des virgules.')" />
                <x-tg.field name="keywords_en" :label="__('Keywords (anglais) *')" :value="$submission->keywords_en" maxlength="255" required help="Five at most, separated by commas." />
            </div>
        </div>
        @include('v2.pages.espace.submissions.partials-nav')
    </form>
@endsection
