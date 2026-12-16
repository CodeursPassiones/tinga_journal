@extends('v2.pages.admin.base')
@section('title', ($member->exists ? 'Modifier un membre' : 'Nouveau membre').' - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('admin-content')
    <p><a class="tg-ad-back" href="{{ route('admin.committees.index') }}">&larr; Comités</a></p>
    <h1>{{ $member->exists ? 'Modifier un membre' : 'Nouveau membre' }}</h1>
    <form class="tg-ad-form" method="post" novalidate
        action="{{ $member->exists ? route('admin.committees.update', $member) : route('admin.committees.store') }}">
        @csrf
        <x-tg.field name="committee_id" as="select" label="Comité *" :options="$committees->pluck('name', 'id')->all()" :value="$member->committee_id" required />
        <x-tg.field name="name" label="Nom *" :value="$member->name" required maxlength="190" />
        <x-tg.field name="title" label="Titre (Pr, Dr…)" :value="$member->title" maxlength="190" />
        <x-tg.field name="function" label="Fonction" :value="$member->function" maxlength="190" />
        <x-tg.field name="institution" label="Institution" :value="$member->institution" maxlength="190" />
        <x-tg.field name="position" type="number" label="Ordre d'affichage" :value="$member->position ?? 0" min="0" help="Les plus petits nombres s'affichent en premier." />
        <button type="submit" class="tg-btn tg-btn-primary">Enregistrer</button>
    </form>
@endsection
