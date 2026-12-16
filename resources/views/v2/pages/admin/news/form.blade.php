@extends('v2.pages.admin.base')
@section('title', ($item->exists ? 'Modifier' : 'Nouvelle').' actualité - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/news.css') }}">
@endsection
@section('admin-content')
    <a class="tg-ad-back" href="{{ route('admin.news.index') }}">&larr; Actualités</a>
    <h1>{{ $item->exists ? 'Modifier l\'actualité' : 'Nouvelle actualité' }}</h1>
    @if (session('flash'))<div class="tg-ad-flash" role="status">{{ session('flash') }}</div>@endif

    <form class="tg-ad-form tg-ad-panel" method="POST" enctype="multipart/form-data"
        action="{{ $item->exists ? route('admin.news.update', $item) : route('admin.news.store') }}">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <x-tg.field name="title" label="Titre *" :value="$item->title" required maxlength="255" />
        <div class="tg-ad-row">
            <x-tg.field name="category" label="Catégorie *" as="select" :options="\App\Models\News::CATEGORIES" :value="$item->category" />
            <x-tg.field name="status" label="Statut *" as="select" :options="['draft' => 'Brouillon', 'published' => 'Publié']" :value="$item->status" />
        </div>
        <x-tg.field name="published_at" label="Date de publication" type="date" :value="$item->published_at?->format('Y-m-d')" help="Laissez vide pour utiliser la date du jour à la publication." />
        <x-tg.field name="excerpt" label="Extrait" as="textarea" rows="3" :value="$item->excerpt" maxlength="500" />
        <x-tg.field name="body" label="Corps (Markdown simple) *" as="textarea" rows="14" :value="$item->body" required
            help="Markdown : **gras**, *italique*, ## intertitre, > citation, listes, [lien](https://…). Le HTML brut est supprimé." />

        <div class="tg-ad-row">
            <x-tg.field name="issue_id" label="Numéro lié" as="select" :options="['' => 'Aucun'] + $issues->mapWithKeys(fn ($i) => [$i->id => $i->title])->all()" :value="$item->issue_id" />
            <x-tg.field name="call_id" label="Appel lié" as="select" :options="['' => 'Aucun'] + $calls->pluck('title', 'id')->all()" :value="$item->call_id" />
        </div>

        <x-tg.field name="image" label="Image (JPG, PNG ou WebP, 4 Mo max.)" type="file" accept="image/jpeg,image/png,image/webp" />
        @if ($item->image_path)
            <p class="tg-ad-curimg"><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="" width="160">
                <label><input type="checkbox" name="remove_image" value="1"> Retirer l'image</label></p>
        @endif
        <x-tg.field name="image_credit" label="Crédit de l'image" :value="$item->image_credit" maxlength="255" />

        <button class="tg-btn tg-btn-primary" type="submit">Enregistrer</button>
    </form>
@endsection
