{{-- Listes de liens des rubriques « À propos » et « Instructions ». --}}
    <h2 class="tg-sec">@lang('À propos')</h2>
    <ul>
        <li><a href="{{ route('web.administration.about') }}" @if (request()->routeIs('web.administration.about')) aria-current="page" @endif>@lang('Qui sommes-nous ?')</a></li>
        <li><a href="{{ route('web.administration.redaction') }}" @if (request()->routeIs('web.administration.redaction')) aria-current="page" @endif>@lang('Comité de rédaction')</a></li>
        <li><a href="{{ route('web.administration.gestion') }}" @if (request()->routeIs('web.administration.gestion')) aria-current="page" @endif>@lang('Comité de gestion')</a></li>
        <li><a href="{{ route('web.administration.scientifique') }}" @if (request()->routeIs('web.administration.scientifique')) aria-current="page" @endif>@lang('Comité scientifique et de lecture')</a></li>
    </ul>
    <h2 class="tg-sec">@lang('Instructions')</h2>
    <ul>
        <li><a href="{{ route('web.instructions.normes') }}" @if (request()->routeIs('web.instructions.normes')) aria-current="page" @endif>@lang('Normes éditoriales')</a></li>
        <li><a href="{{ route('web.instructions.rapporteurs') }}" @if (request()->routeIs('web.instructions.rapporteurs')) aria-current="page" @endif>@lang('Instructions aux rapporteurs')</a></li>
    </ul>
