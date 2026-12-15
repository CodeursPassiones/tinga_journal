<div class="tg-modal" id="UpdateVolumeModal{{ $volume->id }}" role="dialog" aria-modal="true" aria-labelledby="UpdateVolumeModal{{ $volume->id }}-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="UpdateVolumeModal{{ $volume->id }}-title">Mettre à jour le volume</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form class="modelUpdateForm" data-model-update-url="{{ route('admin.volumes.update') }}">
                <input type="hidden" name="volume_id" value="{{ $volume->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="volume-title-{{ $volume->id }}">Titre <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="title" id="volume-title-{{ $volume->id }}" class="tg-input" placeholder="Titre" value="{{ $volume->title }}" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="volume-year-{{ $volume->id }}">Année</label>
                    <input type="number" inputmode="numeric" min="1900" max="2100" step="1" name="year" id="volume-year-{{ $volume->id }}" class="tg-input" placeholder="YYYY" value="{{ $volume->year }}">
                </div>
                <button class="tg-btn tg-btn-primary modelUpdateBtn" type="submit">
                    <span class="normal-status">Mettre à jour</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
