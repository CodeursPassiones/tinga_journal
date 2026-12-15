@extends('v2.pages.admin.articles.view.base')
@section('article-form')
    <section class="tg-ad-panel" aria-labelledby="tg-meta-title">
        <h2 id="tg-meta-title">Métadonnées de l'article</h2>
        <form id="articleMetadataForm" data-store-url="{{ route('admin.articles.store.metadata') }}"
            data-next-url="{{ route('admin.articles.view.files', $article->matricule) }}">
            @csrf
            <input type="hidden" name="article_id" value="{{ $article->id }}">
            <div class="tg-ad-grid2">
                <div class="tg-field">
                    <label class="tg-label" for="prefix">Préfixe</label>
                    <input type="text" name="prefix" id="prefix" class="tg-input" placeholder="Préfixe" value="{{ $article->prefix }}" aria-describedby="prefix-help">
                    <p class="tg-help" id="prefix-help">Exemples : « Un », « Le ».</p>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="title">Titre <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="title" id="title" class="tg-input" placeholder="Titre de l'article" value="{{ $article->title }}" required>
                </div>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="subtitle">Sous-titre</label>
                <input type="text" name="subtitle" id="subtitle" class="tg-input" placeholder="Sous-titre de l'article" value="{{ $article->subtitle }}">
            </div>
            <div class="tg-field">
                <label class="tg-label" for="keywords">Mots clés</label>
                <input type="text" name="keywords" id="keywords" class="tg-input" placeholder="Mots clés" value="{{ $article->keywords }}">
            </div>
            <div class="tg-field">
                <label class="tg-label" for="discipline">Discipline <span class="tg-req" aria-hidden="true">*</span></label>
                <select name="discipline" id="discipline" class="tg-input" required>
                    <option value="">Choisir la discipline</option>
                    @foreach ($disciplines as $discipline)
                        <option value="{{ $discipline->id }}"
                            {{ $article->discipline_id === $discipline->id ? 'selected' : '' }}>
                            {{ $discipline->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="citation">Citation</label>
                <textarea id="citation" name="citation" class="tg-input">{{ $article->citation }}</textarea>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="abstract">Résumé <span class="tg-req" aria-hidden="true">*</span></label>
                <textarea id="abstract" name="abstract" class="tg-input" rows="8">{{ $article->abstract }}</textarea>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="en_abstract">Résumé en anglais <span class="tg-req" aria-hidden="true">*</span></label>
                <textarea id="en_abstract" name="en_abstract" class="tg-input" rows="8">{{ $article->en_abstract }}</textarea>
            </div>
            <button class="tg-btn tg-btn-primary" id="articleMetadataBtn" type="submit">
                <span class="normal-status">Enregistrer et continuer</span>
                <span class="indicateur d-none">Chargement...</span>
            </button>
        </form>
    </section>
@endsection
@push('js')
    <script>
        window.articleMtl = "{{ $article->matricule }}"
    </script>
@endpush
