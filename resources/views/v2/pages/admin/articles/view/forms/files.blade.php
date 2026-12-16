@extends('v2.pages.admin.articles.view.base')
@section('article-form')
    <section class="tg-ad-panel" aria-labelledby="tg-files-title">
        <h2 id="tg-files-title">Modification des fichiers</h2>
        <form id="articleFilesForm" enctype="multipart/form-data" data-store-url="{{ route('admin.articles.store.files') }}">
            @csrf
            @method('POST')
            <input type="hidden" name="article_id" value="{{ $article->id }}">

            @if ($article->image_path && $article->image_path !== '/assets/images/thumbnails/img-02.jpg')
                <div class="tg-field">
                    <p class="tg-label">Image actuelle</p>
                    <img src="{{ asset($article->image_path) }}" alt="Image de l'article" class="tg-ad-curimg">
                    <label class="tg-check" for="delete_image">
                        <input type="checkbox" name="delete_image" id="delete_image"> Supprimer cette image
                    </label>
                </div>
            @endif

            <div class="tg-field">
                <label class="tg-label" for="imageUpload">Nouvelle image</label>
                <input type="file" name="image" id="imageUpload" accept="image/png, image/jpeg, image/gif" aria-describedby="imageUpload-help">
                <p class="tg-help" id="imageUpload-help">PNG, JPEG ou GIF, 2 Mo maximum.</p>
            </div>

            @if ($article->files && $article->files->count() > 0)
                <fieldset class="tg-field" style="border:0;padding:0;margin:0 0 18px;">
                    <legend class="tg-label">Fichiers PDF actuels (cochez pour supprimer)</legend>
                    <ul class="tg-ad-files">
                        @foreach ($article->files as $file)
                            <li>
                                <a href="{{ route('web.files.download', ['file' => $file->id, 'inline' => 1]) }}" target="_blank" rel="noopener">{{ $file->name }}</a>
                                <label class="tg-check" style="margin:0" for="delete_file_{{ $file->id }}">
                                    <input type="checkbox" name="delete_files[]" id="delete_file_{{ $file->id }}" value="{{ $file->id }}">
                                    Supprimer
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </fieldset>
            @endif

            <div class="tg-field">
                <label class="tg-label" for="pdfUpload">Ajouter des fichiers PDF</label>
                <input type="file" name="files[]" id="pdfUpload" accept="application/pdf" multiple aria-describedby="pdfUpload-help">
                <p class="tg-help" id="pdfUpload-help">PDF uniquement, 10 Mo maximum par fichier.</p>
            </div>

            <button class="tg-btn tg-btn-primary" id="articleFilesBtn" type="submit">
                <span class="normal-status">Mettre à jour</span>
                <span class="indicateur d-none">Chargement...</span>
            </button>
        </form>
    </section>
@endsection
