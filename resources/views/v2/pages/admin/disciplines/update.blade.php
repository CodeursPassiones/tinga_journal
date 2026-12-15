<div class="tg-modal" id="UpdateDisciplineModal{{ $discipline->id }}" role="dialog" aria-modal="true" aria-labelledby="UpdateDisciplineModal{{ $discipline->id }}-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="UpdateDisciplineModal{{ $discipline->id }}-title">Mettre à jour la discipline</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form class="modelUpdateForm" data-model-update-url="{{ route('admin.disciplines.update') }}">
                <input type="hidden" name="discipline_id" value="{{ $discipline->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="discipline-name-{{ $discipline->id }}">Libellé <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="name" id="discipline-name-{{ $discipline->id }}" class="tg-input" placeholder="Libellé" value="{{ $discipline->name }}" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="discipline-description-{{ $discipline->id }}">Description</label>
                    <textarea name="description" id="discipline-description-{{ $discipline->id }}" class="tg-input">{{ $discipline->description }}</textarea>
                </div>
                <button class="tg-btn tg-btn-primary modelUpdateBtn" type="submit">
                    <span class="normal-status">Mettre à jour</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
