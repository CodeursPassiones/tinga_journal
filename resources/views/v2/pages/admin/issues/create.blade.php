<div class="tg-modal" id="addIssueModal" role="dialog" aria-modal="true" aria-labelledby="addIssueModal-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="addIssueModal-title">Nouveau numéro</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form id="modelAddForm" data-model-add-url="{{ route('admin.issues.store') }}">
                <input type="hidden" name="volume_id" value="{{ $volume->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="add-issue-title">Titre <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="title" id="add-issue-title" class="tg-input" placeholder="Titre" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="add-issue-date">Date de publication</label>
                    <input type="date" name="publication_date" id="add-issue-date" class="tg-input" value="">
                </div>
                <button class="tg-btn tg-btn-primary" type="submit" id="modelAddBtn">
                    <span class="normal-status">Créer</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
