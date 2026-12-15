<div class="tg-modal" id="UpdateIssueModal{{ $issue->id }}" role="dialog" aria-modal="true" aria-labelledby="UpdateIssueModal{{ $issue->id }}-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="UpdateIssueModal{{ $issue->id }}-title">Mettre à jour le numéro</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form class="modelUpdateForm" data-model-update-url="{{ route('admin.issues.update') }}">
                <input type="hidden" name="issue_id" value="{{ $issue->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="issue-title-{{ $issue->id }}">Titre <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="title" id="issue-title-{{ $issue->id }}" class="tg-input" placeholder="Titre" value="{{ $issue->title }}" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="issue-date-{{ $issue->id }}">Date de publication</label>
                    <input type="date" name="publication_date" id="issue-date-{{ $issue->id }}" class="tg-input" value="{{ $issue->publication_date }}">
                </div>
                <button class="tg-btn tg-btn-primary modelUpdateBtn" type="submit">
                    <span class="normal-status">Mettre à jour</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
