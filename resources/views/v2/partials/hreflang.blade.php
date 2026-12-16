{{-- Lot J : alternates de langue (URL avec ?hl=, mémorisé en session par le middleware SetLocale). --}}
@php
    $tgHrefBase = request()->url();
    $tgHrefQuery = request()->except(\App\Support\Locale::QUERY_PARAM);
    $tgHref = fn (?string $l) => $tgHrefBase.'?'.http_build_query($tgHrefQuery + ($l ? [\App\Support\Locale::QUERY_PARAM => $l] : []));
@endphp
    <link rel="alternate" hreflang="fr" href="{{ rtrim($tgHref('fr'), '?') }}">
    <link rel="alternate" hreflang="en" href="{{ rtrim($tgHref('en'), '?') }}">
    <link rel="alternate" hreflang="x-default" href="{{ rtrim($tgHref(null), '?') }}">
