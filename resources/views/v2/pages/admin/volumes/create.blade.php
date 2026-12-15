<div class="tg-modal" id="addVolumeModal" role="dialog" aria-modal="true" aria-labelledby="addVolumeModal-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="addVolumeModal-title">Nouveau volume</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form id="modelAddForm" data-model-add-url="{{ route('admin.volumes.store') }}">
                <input type="hidden" name="journal_id" value="{{ $journal->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="add-volume-title">Titre <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="title" id="add-volume-title" class="tg-input" placeholder="Titre" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="add-volume-year">Année</label>
                    <input type="number" inputmode="numeric" min="1900" max="2100" step="1" name="year" id="add-volume-year" class="tg-input" placeholder="YYYY">
                </div>
                <button class="tg-btn tg-btn-primary" type="submit" id="modelAddBtn">
                    <span class="normal-status">Créer</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
