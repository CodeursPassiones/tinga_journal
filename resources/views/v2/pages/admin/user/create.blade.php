<div class="tg-modal" id="addUserModal" role="dialog" aria-modal="true" aria-labelledby="addUserModal-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="addUserModal-title">Ajouter un utilisateur</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form id="modelAddForm" data-model-add-url="{{ route('admin.users.store') }}" autocomplete="off">
                <div class="tg-field">
                    <label class="tg-label" for="add-user-lastname">Nom <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="lastname" id="add-user-lastname" class="tg-input" placeholder="Nom" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="add-user-firstname">Prénom <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="firstname" id="add-user-firstname" class="tg-input" placeholder="Prénom" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="add-user-email">Email <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="email" name="email" id="add-user-email" class="tg-input" placeholder="Email" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="add-user-password">Mot de passe <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="password" name="password" id="add-user-password" class="tg-input" autocomplete="new-password" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="add-user-password-confirmation">Confirmer le mot de passe <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="password" name="password_confirmation" id="add-user-password-confirmation" class="tg-input" autocomplete="new-password" required>
                </div>
                <fieldset class="tg-radios">
                    <legend>Rôle</legend>
                    @foreach ($roles as $role)
                        <label for="sj-a{{ $role->id }}">
                            <input id="sj-a{{ $role->id }}" type="radio" name="role" value="{{ $role->name }}">
                            {{ __(\App\Models\User::ROLE_LABELS[$role->name] ?? $role->name) }}
                        </label>
                    @endforeach
                </fieldset>
                <button class="tg-btn tg-btn-primary" type="submit" id="modelAddBtn">
                    <span class="normal-status">Créer</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
