<section class="tg-ad-panel" aria-labelledby="tg-infos-title">
    <h2 id="tg-infos-title">Informations personnelles</h2>
    <form class="modelUpdateForm" data-model-update-url="{{ route('admin.account.update.info') }}">
        <input type="hidden" name="id" value="{{ auth()->user()->id }}">
        <div class="tg-ad-grid2">
            <div class="tg-field">
                <label class="tg-label" for="firstname">Prénoms <span class="tg-req" aria-hidden="true">*</span></label>
                <input type="text" name="firstname" id="firstname" class="tg-input" placeholder="Vos prénoms" value="{{ auth()->user()->firstname }}" required>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="lastname">Nom <span class="tg-req" aria-hidden="true">*</span></label>
                <input type="text" name="lastname" id="lastname" class="tg-input" placeholder="Votre nom" value="{{ auth()->user()->lastname }}" required>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="salutation">Titre</label>
                <input type="text" name="salutation" id="salutation" class="tg-input" placeholder="Votre titre" value="{{ auth()->user()->salutation }}">
            </div>
            <div class="tg-field">
                <label class="tg-label" for="gender">Genre</label>
                <select name="gender" id="gender" class="tg-input">
                    <option value="Female" {{ auth()->user()->gender == 'Female' ? 'selected' : '' }}>Féminin</option>
                    <option value="Male" {{ auth()->user()->gender == 'Male' ? 'selected' : '' }}>Masculin</option>
                </select>
            </div>
            <div class="tg-field">
                <label class="tg-label" for="birthdate">Date de naissance</label>
                <input type="date" name="birthdate" id="birthdate" class="tg-input" value="{{ auth()->user()->birthdate }}">
            </div>
            <div class="tg-field">
                <label class="tg-label" for="username">Username</label>
                <input type="text" name="username" id="username" class="tg-input" placeholder="Username" value="{{ auth()->user()->username }}">
            </div>
        </div>
        <div class="tg-field">
            <label class="tg-label" for="bio">Biographie</label>
            <textarea name="bio" id="bio" class="tg-input" placeholder="Biographie" rows="5">{{ auth()->user()->bio }}</textarea>
        </div>
        <button class="tg-btn tg-btn-primary modelUpdateBtn" type="submit" id="passUpBtn">
            <span class="normal-status">Mettre à jour</span>
            <span class="indicateur d-none">Chargement...</span>
        </button>
    </form>
</section>
