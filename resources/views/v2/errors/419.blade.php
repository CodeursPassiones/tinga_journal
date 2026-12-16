@extends('v2.base')
@section('title', __('Session expirée') . ' | Tɩ́ɩ́ŋá')
@section('robots', 'noindex,nofollow')
@section('web-content')
    @php
        $tgBack = url()->previous();
        $tgSameSite = str_starts_with($tgBack, url('/').'/') && $tgBack !== url()->current();
    @endphp
    <div class="tg-error-page">
        <span class="tg-error-code" aria-hidden="true">419</span>
        <h1>@lang('Page expirée')</h1>
        <p class="tg-muted">@lang('Votre session a expiré, par exemple après une longue période d\'inactivité. Rien n\'a été perdu : votre brouillon est conservé.')</p>
        <p>@lang('Reconnectez-vous pour reprendre là où vous étiez.')</p>
        <p>
            <x-tg.button :href="route('login')">@lang('Se reconnecter')</x-tg.button>
        </p>
        @if ($tgSameSite)
            <p><a href="{{ $tgBack }}">@lang('Retourner à la page précédente')</a></p>
        @endif
        <p><a href="{{ route('home') }}">@lang('Retour à l\'accueil')</a></p>
    </div>
@endsection
