@extends('v2.pages.admin.base')
@section('title', ($item->exists ? 'Modifier' : 'Nouvel').' appel - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
@endsection
@section('admin-content')
    <a class="tg-ad-back" href="{{ route('admin.calls.index') }}">&larr; Appels à contributions</a>
    <h1>{{ $item->exists ? 'Modifier l\'appel' : 'Nouvel appel à contributions' }}</h1>
    @if (session('flash'))<div class="tg-ad-flash" role="status">{{ session('flash') }}</div>@endif

    <form class="tg-ad-form tg-ad-panel" method="POST" enctype="multipart/form-data"
        action="{{ $item->exists ? route('admin.calls.update', $item) : route('admin.calls.store') }}">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <x-tg.field name="title" label="Titre *" :value="$item->title" required maxlength="255" />
        <x-tg.field name="theme" label="Thème" :value="$item->theme" maxlength="255" />
        <div class="tg-ad-row">
            <x-tg.field name="deadline" label="Date limite" type="date" :value="$item->deadline?->format('Y-m-d')" />
            <x-tg.field name="status" label="Statut *" as="select" :options="\App\Models\Call::STATUSES" :value="$item->status" />
        </div>
        <x-tg.field name="issue_id" label="Numéro visé" as="select" :options="['' => 'Aucun'] + $issues->mapWithKeys(fn ($i) => [$i->id => $i->title])->all()" :value="$item->issue_id" />
        <x-tg.field name="summary" label="Résumé" as="textarea" rows="3" :value="$item->summary" maxlength="1000" />
        <x-tg.field name="body" label="Texte (Markdown simple) *" as="textarea" rows="14" :value="$item->body" required
            help="Markdown : **gras**, *italique*, ## intertitre, > citation, listes, [lien](https://…). Le HTML brut est supprimé." />

        <x-tg.field name="pdf" label="PDF de l'appel (10 Mo max.)" type="file" accept="application/pdf" />
        @if ($item->pdf_path)
            <p class="tg-ad-curimg"><a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->pdf_path) }}">PDF actuel</a>
                <label><input type="checkbox" name="remove_pdf" value="1"> Retirer le PDF</label></p>
        @endif

        <button class="tg-btn tg-btn-primary" type="submit">Enregistrer</button>
    </form>
@endsection
