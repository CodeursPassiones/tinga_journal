{{-- Fil de messages en texte brut (échappé, retours à la ligne conservés par le CSS). --}}
{{-- Variables : $messages, $labeler (fn(message): string), $action (URL), $fieldId, $legend --}}
<div class="tg-wf-thread" id="{{ $fieldId }}-thread">
    @forelse ($messages as $m)
        <article class="tg-wf-msg @if (isset($mine) && $mine($m)) is-mine @endif">
            <header><b>{{ $labeler($m) }}</b> <time datetime="{{ $m->created_at->toIso8601String() }}">{{ $m->created_at->translatedFormat('j F Y, H:i') }}</time></header>
            <p class="tg-wf-text">{{ $m->text }}</p>
        </article>
    @empty
        <p class="tg-ad-empty">@lang('Aucun message pour le moment.')</p>
    @endforelse
</div>
@unless (! empty($closed))
<form method="post" action="{{ $action }}" class="tg-wf-form">
    @csrf
    <div class="tg-field">
        <label class="tg-label" for="{{ $fieldId }}">{{ $legend }}</label>
        <textarea class="tg-input" id="{{ $fieldId }}" name="text" rows="4" maxlength="5000" required></textarea>
    </div>
    <button class="tg-btn tg-btn-primary tg-btn-sm" type="submit">@lang('Envoyer')</button>
</form>
@endunless
