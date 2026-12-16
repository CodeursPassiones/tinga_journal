@extends('v2.pages.admin.base')
@section('title', ($document->exists ? 'Modifier un document' : 'Nouveau document').' - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('admin-content')
    <p><a class="tg-ad-back" href="{{ route('admin.documents.index') }}">&larr; Documents</a></p>
    <h1>{{ $document->exists ? 'Modifier un document' : 'Nouveau document' }}</h1>
    <form class="tg-ad-form" method="post" enctype="multipart/form-data" novalidate
        action="{{ $document->exists ? route('admin.documents.update', $document) : route('admin.documents.store') }}">
        @csrf
        <x-tg.field name="label" label="Libellé *" :value="$document->label" required maxlength="190" />
        <x-tg.field name="category" as="select" label="Catégorie *" :options="\App\Models\Document::CATEGORIES" :value="$document->category" required />
        <x-tg.field name="position" type="number" label="Ordre d'affichage" :value="$document->position ?? 0" min="0" />
        <x-tg.field name="file" type="file" label="Fichier (PDF ou DOCX, 10 Mo max){{ $document->exists ? '' : ' *' }}" accept=".pdf,.docx" :required="! $document->exists"
            :help="$document->exists ? 'Laisser vide pour conserver le fichier actuel.' : null" />
        <button type="submit" class="tg-btn tg-btn-primary">Enregistrer</button>
    </form>
@endsection
