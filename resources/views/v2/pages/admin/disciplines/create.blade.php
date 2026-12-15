<div class="tg-modal" id="addDisciplineModal" role="dialog" aria-modal="true" aria-labelledby="addDisciplineModal-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="addDisciplineModal-title">Ajouter une discipline</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form id="modelAddForm" data-model-add-url="{{ route('admin.disciplines.store') }}">
                <input type="hidden" name="journal_id" value="{{ $journal->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="add-discipline-name">Libellé <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="name" id="add-discipline-name" class="tg-input" placeholder="Libellé" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="add-discipline-description">Description</label>
                    <textarea name="description" id="add-discipline-description" class="tg-input"></textarea>
                </div>
                <button class="tg-btn tg-btn-primary" type="submit" id="modelAddBtn">
                    <span class="normal-status">Créer</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
