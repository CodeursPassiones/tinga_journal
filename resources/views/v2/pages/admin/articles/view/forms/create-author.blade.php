<div class="tg-modal" id="addAuthorModal" role="dialog" aria-modal="true" aria-labelledby="addAuthorModal-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="addAuthorModal-title">Ajouter un auteur</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form id="modelAddForm" data-model-add-url="{{ route('admin.articles.store.author.createSync') }}">
                <input type="hidden" name="article_id" value="{{ $article->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="author-lastname">Nom <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="lastname" id="author-lastname" class="tg-input" placeholder="Nom" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="author-firstname">Prénom <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="firstname" id="author-firstname" class="tg-input" placeholder="Prénom" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="author-email">Email <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="email" name="email" id="author-email" class="tg-input" placeholder="Email" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="author-orcid">ORCID</label>
                    <input type="text" name="orcid" id="author-orcid" class="tg-input" placeholder="ORCID">
                </div>
                <button class="tg-btn tg-btn-primary" type="submit" id="modelAddBtn">
                    <span class="normal-status">Ajouter</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
