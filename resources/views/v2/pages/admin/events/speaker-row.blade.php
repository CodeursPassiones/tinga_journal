<li class="ev-row is-speaker" data-row>
    <div class="tg-field">
        <label class="tg-label" for="sp-name-{{ $i }}">Nom</label>
        <input class="tg-input" type="text" id="sp-name-{{ $i }}" name="speakers[{{ $i }}][name]" value="{{ $sp['name'] ?? '' }}" placeholder="Pr. Ama Amouzou">
    </div>
    <div class="tg-field">
        <label class="tg-label" for="sp-inst-{{ $i }}">Institution</label>
        <input class="tg-input" type="text" id="sp-inst-{{ $i }}" name="speakers[{{ $i }}][institution]" value="{{ $sp['institution'] ?? '' }}">
    </div>
    <div class="tg-field">
        <label class="tg-label" for="sp-role-{{ $i }}">Rôle</label>
        <input class="tg-input" type="text" id="sp-role-{{ $i }}" name="speakers[{{ $i }}][role]" value="{{ $sp['role'] ?? '' }}" placeholder="Conférence inaugurale">
    </div>
    <div class="ev-row-tools">
        <button type="button" class="tg-btn tg-btn-outline ev-js-only" data-up aria-label="Monter cet intervenant">↑</button>
        <button type="button" class="tg-btn tg-btn-outline ev-js-only" data-down aria-label="Descendre cet intervenant">↓</button>
        <button type="button" class="tg-btn tg-btn-danger ev-js-only" data-remove aria-label="Retirer cet intervenant">Retirer</button>
        <label class="ev-check ev-nojs-only"><input type="checkbox" name="speakers[{{ $i }}][remove]" value="1"> Retirer</label>
    </div>
</li>
