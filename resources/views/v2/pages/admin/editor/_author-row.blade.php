{{-- Une ligne d'auteur : champs en notation tableau (authors[i][...]), convertis par x-tg.field. --}}
@php($hasUser = filled($a['user_id'] ?? null))
<fieldset class="tg-ed-author">
    <legend>Auteur {{ $i + 1 }}</legend>
    <div class="tg-ed-grid">
        <x-tg.field :name="'authors.'.$i.'.user_id'" label="Compte existant" as="select"
            :options="$userOptions" :value="$a['user_id'] ?? ''" />
        <x-tg.field :name="'authors.'.$i.'.order'" label="Ordre" type="number" min="1" max="999" :value="$a['order'] ?? ($i + 1)" />
    </div>
    @unless ($hasUser)
        <div class="tg-ed-grid">
            <x-tg.field :name="'authors.'.$i.'.firstname'" label="Prénom (nouveau co-auteur)" :value="$a['firstname'] ?? ''" maxlength="100" />
            <x-tg.field :name="'authors.'.$i.'.lastname'" label="Nom (nouveau co-auteur)" :value="$a['lastname'] ?? ''" maxlength="100" />
        </div>
        <x-tg.field :name="'authors.'.$i.'.email'" label="Courriel (facultatif, aucun message n'est envoyé)" type="email" :value="$a['email'] ?? ''" />
    @endunless
    <div class="tg-ed-grid">
        <x-tg.field :name="'authors.'.$i.'.affiliation'" label="Affiliation" :value="$a['affiliation'] ?? ''" maxlength="255" />
        <x-tg.field :name="'authors.'.$i.'.orcid'" label="ORCID" :value="$a['orcid'] ?? ''" placeholder="0000-0002-1825-0097" help="Format 0000-0000-0000-000X" />
    </div>
    @if ($hasUser || filled($a['firstname'] ?? null) || filled($a['lastname'] ?? null))
        <div class="tg-ed-actions">
            <button type="submit" class="tg-btn tg-btn-outline tg-btn-sm" name="author_move" value="{{ $i }}:up" formnovalidate aria-label="Monter l'auteur {{ $i + 1 }}">↑ Monter</button>
            <button type="submit" class="tg-btn tg-btn-outline tg-btn-sm" name="author_move" value="{{ $i }}:down" formnovalidate aria-label="Descendre l'auteur {{ $i + 1 }}">↓ Descendre</button>
            <button type="submit" class="tg-btn tg-btn-outline tg-btn-sm" name="author_remove" value="{{ $i }}" formnovalidate>Retirer de l'article</button>
        </div>
    @endif
</fieldset>
