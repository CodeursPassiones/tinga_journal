<section class="tg-ad-panel" aria-labelledby="tg-pass-title">
    <h2 id="tg-pass-title">Changer le mot de passe</h2>
    <form class="modelUpdateForm" data-model-update-url="{{ route('admin.account.update.password') }}" autocomplete="off">
        <input type="hidden" name="id" value="{{ auth()->user()->id }}">
        <div class="tg-field">
            <label class="tg-label" for="current_password">Mot de passe actuel <span class="tg-req" aria-hidden="true">*</span></label>
            <input type="password" name="current_password" id="current_password" class="tg-input" autocomplete="current-password" required>
        </div>
        <div class="tg-field">
            <label class="tg-label" for="new_password">Nouveau mot de passe <span class="tg-req" aria-hidden="true">*</span></label>
            <input type="password" name="new_password" id="new_password" class="tg-input" autocomplete="new-password" required aria-describedby="new_password_help">
            <p class="tg-help" id="new_password_help">10 caractères minimum dont une lettre et un chiffre, différent du mot de passe actuel.</p>
        </div>
        <div class="tg-field">
            <label class="tg-label" for="new_password_confirmation">Confirmer le mot de passe <span class="tg-req" aria-hidden="true">*</span></label>
            <input type="password" name="new_password_confirmation" id="new_password_confirmation" class="tg-input" autocomplete="new-password" required>
        </div>
        <button class="tg-btn tg-btn-primary modelUpdateBtn" type="submit">
            <span class="normal-status">Mettre à jour</span>
            <span class="indicateur d-none">Chargement...</span>
        </button>
    </form>
</section>
