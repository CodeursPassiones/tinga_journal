<div class="tg-modal" id="UpdateUserModal{{ $user->id }}" role="dialog" aria-modal="true" aria-labelledby="UpdateUserModal{{ $user->id }}-title" tabindex="-1" hidden>
    <div class="tg-modal-box">
        <div class="tg-modal-head">
            <h2 id="UpdateUserModal{{ $user->id }}-title">Mettre à jour l'utilisateur</h2>
            <button type="button" class="tg-modal-close" data-dismiss="modal" aria-label="Fermer">&times;</button>
        </div>
        <div class="tg-modal-body">
            <form class="modelUpdateForm" data-model-update-url="{{ route('admin.users.update') }}">
                <input type="hidden" name="user_id" value="{{ $user->id }}">
                <div class="tg-field">
                    <label class="tg-label" for="user-lastname-{{ $user->id }}">Nom <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="lastname" id="user-lastname-{{ $user->id }}" class="tg-input" placeholder="Nom" value="{{ $user->lastname }}" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="user-firstname-{{ $user->id }}">Prénom <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="text" name="firstname" id="user-firstname-{{ $user->id }}" class="tg-input" placeholder="Prénom" value="{{ $user->firstname }}" required>
                </div>
                <div class="tg-field">
                    <label class="tg-label" for="user-email-{{ $user->id }}">Email <span class="tg-req" aria-hidden="true">*</span></label>
                    <input type="email" name="email" id="user-email-{{ $user->id }}" class="tg-input" placeholder="Email" value="{{ $user->email }}" required>
                </div>
                <fieldset class="tg-radios">
                    <legend>Rôle</legend>
                    @foreach ($roles as $role)
                        <label for="sj-{{ $role->id . $user->id }}">
                            <input id="sj-{{ $role->id . $user->id }}" type="radio" name="role" value="{{ $role->name }}"
                                {{ $user->roles->contains('id', $role->id) ? 'checked' : '' }}>
                            {{ __(\App\Models\User::ROLE_LABELS[$role->name] ?? $role->name) }}
                        </label>
                    @endforeach
                </fieldset>
                <button class="tg-btn tg-btn-primary modelUpdateBtn" type="submit">
                    <span class="normal-status">Mettre à jour</span>
                    <span class="indicateur d-none">Chargement...</span>
                </button>
            </form>
        </div>
    </div>
</div>
