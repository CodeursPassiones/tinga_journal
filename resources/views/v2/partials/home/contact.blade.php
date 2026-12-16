{{-- Bloc Contact (accueil, colonne droite), depuis les paramètres de la revue. --}}
@php
    $tgAddress = tinga_setting('journal.address');
    $tgEmail = tinga_setting('journal.email');
    $tgPhones = array_filter((array) tinga_setting('journal.phones', []));
@endphp
@if ($tgAddress || $tgEmail || $tgPhones)
<section class="tg-side" aria-labelledby="home-contact">
    <h2 class="tg-sec" id="home-contact">Contact</h2>
    <dl>
        @if ($tgAddress)<dt>Adresse</dt><dd>{{ $tgAddress }}</dd>@endif
        @if ($tgEmail)<dt>Courriel</dt><dd><a href="mailto:{{ $tgEmail }}">{{ $tgEmail }}</a></dd>@endif
        @if ($tgPhones)<dt>Téléphone</dt><dd>{{ implode(' · ', $tgPhones) }}</dd>@endif
    </dl>
    @if (Route::has('v2.contact.show'))<p><a href="{{ route('v2.contact.show') }}">Nous écrire</a></p>@endif
</section>
@endif
