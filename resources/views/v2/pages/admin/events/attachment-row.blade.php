<li class="ev-row is-file" data-row>
    @if (! empty($at['id']))
        <input type="hidden" name="attachments[{{ $i }}][id]" value="{{ $at['id'] }}">
    @endif
    <div class="tg-field">
        <label class="tg-label" for="at-label-{{ $i }}">Libellé</label>
        <input class="tg-input" type="text" id="at-label-{{ $i }}" name="attachments[{{ $i }}][label]" value="{{ $at['label'] ?? '' }}" placeholder="Programme complet">
    </div>
    <div class="tg-field">
        <label class="tg-label" for="at-file-{{ $i }}">{{ $current ? 'Remplacer le fichier (PDF)' : 'Fichier (PDF)' }}</label>
        <input class="tg-input" type="file" id="at-file-{{ $i }}" name="attachments[{{ $i }}][file]" accept="application/pdf,.pdf">
        @if ($current)
            <p class="ev-hint">Actuel : <a href="{{ \App\Support\EventPresenter::fileUrl($current->path) }}" target="_blank" rel="noopener">{{ basename($current->path) }}</a> ({{ \App\Support\EventPresenter::size($current->size) }})</p>
        @endif
    </div>
    <div class="ev-row-tools">
        <button type="button" class="tg-btn tg-btn-outline ev-js-only" data-up aria-label="Monter cette pièce jointe">↑</button>
        <button type="button" class="tg-btn tg-btn-outline ev-js-only" data-down aria-label="Descendre cette pièce jointe">↓</button>
        <button type="button" class="tg-btn tg-btn-danger ev-js-only" data-remove aria-label="Retirer cette pièce jointe">Retirer</button>
        <label class="ev-check ev-nojs-only"><input type="checkbox" name="attachments[{{ $i }}][remove]" value="1"> Retirer</label>
    </div>
</li>
