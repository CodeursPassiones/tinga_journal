{{-- Fiche de la revue (accueil, colonne droite), depuis les paramètres de la revue. --}}
<section class="tg-side" aria-labelledby="home-fiche">
    <h2 class="tg-sec" id="home-fiche">Fiche de la revue</h2>
    <dl>
        @if ($v = tinga_setting('journal.publisher'))<dt>Éditeur</dt><dd>{{ $v }}</dd>@endif
        @if ($v = tinga_setting('journal.issn'))<dt>ISSN</dt><dd>{{ $v }}</dd>@endif
        @if ($v = tinga_setting('journal.languages'))<dt>Langues</dt><dd>{{ $v }}</dd>@endif
        @if (trim((string) config('tinga.doi_prefix')) !== '')<dt>Préfixe DOI</dt><dd>{{ config('tinga.doi_prefix') }}</dd>@endif
    </dl>
    @if (Route::has('v2.about'))<p><a href="{{ route('v2.about') }}">En savoir plus sur la revue</a></p>@endif
</section>
