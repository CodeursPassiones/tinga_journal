{{-- Barre de recherche / tri. Hooks de app-js/filter/filter.js : #searchForm[data-model-url], #searchBtn, #sortOrder[data-name][data-sortOrder], #sortBy[name=sort_by]. --}}
<div class="tg-ad-toolbar">
    <form id="searchForm" role="search" data-model-url="{{ $url }}" onsubmit="return false;">
        <div class="tg-field">
            <label class="tg-label" for="tg-search">Rechercher</label>
            <input type="search" name="search" id="tg-search" class="tg-input" placeholder="Rechercher"
                value="{{ request('search') }}">
        </div>
        <button type="submit" class="tg-btn tg-btn-outline" id="searchBtn">Rechercher</button>
        <button type="button" class="tg-btn tg-btn-outline" id="sortOrder" data-name="sort_order"
            data-sortOrder="{{ $sortOrder }}"
            aria-label="Inverser l'ordre de tri (actuellement {{ $sortOrder === 'asc' ? 'croissant' : 'décroissant' }})">
            Ordre {{ $sortOrder === 'asc' ? 'croissant ↑' : 'décroissant ↓' }}
        </button>
        @isset($sortOptions)
            <div class="tg-field">
                <label class="tg-label" for="sortBy">Ordonner par</label>
                <select name="sort_by" id="sortBy" class="tg-input">
                    <option value="" disabled>Ordonner</option>
                    @foreach ($sortOptions as $value => $label)
                        <option value="{{ $value }}" {{ request('sort_by') == $value ? 'selected' : '' }}>
                            {{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endisset
    </form>
    @isset($createModal)
        <button type="button" class="tg-btn tg-btn-primary" data-toggle="modal" data-target="{{ $createModal }}">
            {{ $createLabel ?? 'Créer' }}</button>
    @endisset
</div>
