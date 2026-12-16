@php
    $tgNav = \App\Support\Menu::publicNav();
    $tgUser = auth()->user();
    $tgAccount = \App\Support\Menu::accountLink($tgUser);
    $tgSubmit = \App\Support\Menu::submitUrl();
    $tgLang = \App\Support\Menu::languageUrl();
@endphp
<header class="tg-header">
    <div class="tg-topbar tg-on-nuit">
        <div class="tg-topbar-in">
            <span>@lang('Laboratoire Langues, Littératures et Développement (LaLD) · Université de Kara')</span>
            <span class="tg-topbar-links">
                @if ($tgLang)
                    @php $tgOther = \App\Support\Locale::other(); @endphp
                    <a href="{{ $tgLang }}" hreflang="{{ $tgOther }}" lang="{{ $tgOther }}" rel="nofollow">{{ $tgOther === 'en' ? 'English' : 'Français' }}</a>
                @endif
                @guest
                    <a href="{{ $tgAccount['url'] }}">{{ $tgAccount['label'] }}</a>
                @endguest
                @auth
                    @if ($tgAccount['url'])
                        <a href="{{ $tgAccount['url'] }}">{{ $tgAccount['label'] }}</a>
                    @endif
                    <a href="{{ route('logout') }}">@lang('Déconnexion')</a>
                @endauth
            </span>
        </div>
    </div>

    <div class="tg-masthead">
        <a class="tg-brand" href="{{ route('home') }}">
            <img src="{{ asset('assets/images/logo-templates/logo.png') }}" alt="@lang('Logo de la revue Tɩ́ɩ́ŋá')" width="64" height="49">
            <span>
                <span class="tg-brand-name">Tɩ́ɩ́ŋá</span>
                <span class="tg-brand-tag">@lang('Revue Langues, Littératures, Arts et Culture')</span>
            </span>
        </a>
        <form class="tg-search" role="search" method="get" action="{{ route('web.articles.list') }}">
            <label class="tg-sr" for="tg-q-desktop">@lang('Rechercher dans la revue')</label>
            <input id="tg-q-desktop" type="search" name="search" placeholder="@lang('Rechercher dans la revue')" value="{{ request('search') }}">
            <button type="submit">@lang('OK')</button>
        </form>
    </div>

    <div class="tg-navbar">
        <div class="tg-navbar-in">
            <button type="button" class="tg-burger" data-tg-burger aria-expanded="false" aria-controls="tg-nav">@lang('Menu')</button>
            <nav class="tg-nav" id="tg-nav" aria-label="@lang('Navigation principale')">
                @foreach ($tgNav as $item)
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
            @if ($tgSubmit)
                <a class="tg-btn tg-btn-primary tg-btn-sm" href="{{ $tgSubmit }}">@lang('Soumettre un article')</a>
            @endif
        </div>
    </div>
    <form class="tg-search tg-mobile-search" role="search" method="get" action="{{ route('web.articles.list') }}">
        <label class="tg-sr" for="tg-q-mobile">@lang('Rechercher dans la revue')</label>
        <input id="tg-q-mobile" type="search" name="search" placeholder="@lang('Rechercher dans la revue')" value="{{ request('search') }}">
        <button type="submit">@lang('OK')</button>
    </form>
</header>
