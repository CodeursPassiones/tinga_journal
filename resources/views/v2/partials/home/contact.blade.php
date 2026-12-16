{{-- Bloc Contact (accueil, colonne droite), depuis les paramètres de la revue. --}}
<section class="tg-side" aria-labelledby="home-contact">
    <h2 class="tg-sec" id="home-contact">Contact</h2>
    <dl>
        @if ($v = tinga_setting('journal.address'))<dt>Adresse</dt><dd>{{ $v }}</dd>@endif
        @if ($v = tinga_setting('journal.email'))<dt>Courriel</dt><dd><a href="mailto:{{ $v }}">{{ $v }}</a></dd>@endif
        @if ($phones = (array) tinga_setting('journal.phones', []))<dt>Téléphone</dt><dd>{{ implode(' · ', $phones) }}</dd>@endif
    </dl>
    @if (Route::has('v2.contact.show'))<p><a href="{{ route('v2.contact.show') }}">Nous écrire</a></p>@endif
</section>
