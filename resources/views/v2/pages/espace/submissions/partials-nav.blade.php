{{-- Bouton par défaut (touche Entrée) = « Suivant » / « Envoyer », placé en premier dans le DOM. --}}
<div class="tg-sb-nav">
    <button class="tg-sb-default" type="submit" name="action" value="{{ $step === 4 ? 'submit' : 'next' }}" tabindex="-1" aria-hidden="true">@lang('Suivant')</button>
    @if ($step > 1)
        <button class="tg-btn tg-btn-outline" type="submit" name="action" value="prev" formnovalidate>@lang('Précédent')</button>
    @endif
    <button class="tg-btn tg-btn-outline" type="submit" name="action" value="save" formnovalidate>@lang('Enregistrer le brouillon')</button>
    <span class="tg-sb-spacer"></span>
    @if ($step < 4)
        <button class="tg-btn tg-btn-primary" type="submit" name="action" value="next">@lang('Suivant')</button>
    @else
        <button class="tg-btn tg-btn-primary" type="submit" name="action" value="submit">@lang('Envoyer la soumission')</button>
    @endif
</div>
