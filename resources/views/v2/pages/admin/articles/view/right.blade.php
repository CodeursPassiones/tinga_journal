<aside class="tg-ad-panel" aria-labelledby="tg-progress-title">
    <h2 id="tg-progress-title">Avancement de l'article</h2>
    <p class="tg-help">Complétez les éléments suivants avant de soumettre.</p>
    @php
        // Calculer le pourcentage de progression (même règle que le design actuel)
        $progress = 0;
        if ($article->title !== null) {
            $progress += 25;
        }
        if (!$article->articleUsers->isEmpty()) {
            $progress += 25;
        }
        if ($article->abstract !== null) {
            $progress += 25;
        }
        if (!$article->files->isEmpty()) {
            $progress += 25;
        }
    @endphp
    <div class="tg-ad-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}"
        aria-label="Avancement"><span style="width: {{ $progress }}%;"></span></div>
    <p><strong>{{ $progress }}% complété</strong></p>

    <ul class="tg-ad-checks">
        <li class="{{ $article->title !== null ? 'is-ok' : 'is-ko' }}">Titre de l'article <span class="tg-muted">({{ $article->title !== null ? 'fait' : 'manquant' }})</span></li>
        <li class="{{ $article->abstract !== null ? 'is-ok' : 'is-ko' }}">Résumé de l'article <span class="tg-muted">({{ $article->abstract !== null ? 'fait' : 'manquant' }})</span></li>
        <li class="{{ !$article->files->isEmpty() ? 'is-ok' : 'is-ko' }}">Fichiers chargés <span class="tg-muted">({{ !$article->files->isEmpty() ? 'fait' : 'manquant' }})</span></li>
        <li class="{{ !$article->articleUsers->isEmpty() ? 'is-ok' : 'is-ko' }}">Au moins un auteur <span class="tg-muted">({{ !$article->articleUsers->isEmpty() ? 'fait' : 'manquant' }})</span></li>
    </ul>

    <form id="submitArticleForm" action="">
        <input type="hidden" name="article_id" value="{{ $article->id }}">
        @if ($article->state === 'VALID' && $article->status === 'DRAFT')
            <label class="tg-check" for="submit-agree">
                <input type="checkbox" name="agree" id="submit-agree">
                <span>J'accepte les termes et conditions de soumission de l'article</span>
            </label>
        @endif
        <button class="tg-btn tg-btn-primary {{ $article->status != 'DRAFT' ? 'd-none' : '' }}" id="submitArticleBtn"
            type="submit" {{ $article->state == 'INVALID' ? 'disabled' : '' }}>
            <span class="normal-status">Soumettre</span>
            <span class="indicateur d-none">Chargement...</span>
        </button>
    </form>
</aside>
