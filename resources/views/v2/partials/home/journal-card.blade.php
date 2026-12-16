{{-- Fiche de la revue (accueil, colonne droite), depuis les paramètres de la revue. --}}
@php
    $tgFiche = [
        'Éditeur' => tinga_setting('journal.publisher'),
        'ISSN' => tinga_setting('journal.issn'),
        'Langues' => tinga_setting('journal.languages'),
        'Préfixe DOI' => trim((string) config('tinga.doi_prefix')) !== '' ? config('tinga.doi_prefix') : null,
    ];
@endphp
@if (array_filter($tgFiche))
<section class="tg-side" aria-labelledby="home-fiche">
    <h2 class="tg-sec" id="home-fiche">Fiche de la revue</h2>
    <dl>
        @foreach (array_filter($tgFiche) as $tgLabel => $tgValue)<dt>{{ $tgLabel }}</dt><dd>{{ $tgValue }}</dd>@endforeach
    </dl>
    @if (Route::has('v2.about'))<p><a href="{{ route('v2.about') }}">En savoir plus sur la revue</a></p>@endif
</section>
@endif
