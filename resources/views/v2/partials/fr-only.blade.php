{{-- Lot J : contenu sans version anglaise. Affiché seulement en anglais. --}}
@if (\App\Support\Locale::isEnglish())
    <p class="tg-fr-only" role="note"><span lang="en">@lang('Contenu disponible en français uniquement.')</span></p>
@endif
