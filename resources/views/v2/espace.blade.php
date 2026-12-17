<!doctype html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @section('robots', 'noindex,nofollow')
    @include('partials.seo-head')
    <link rel="apple-touch-icon" href="{{ asset('assets/apple-touch-icon.png') }}">
    <link rel="icon" href="{{ asset('assets/images/favicon.png') }}" type="image/x-icon">

    <link rel="stylesheet" href="{{ asset_v('assets/css/v2/tinga.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/v2/admin.css') }}">

    @yield('style')
</head>

@php
    $tgUser = auth()->user();
    $tgGroups = \App\Support\Menu::espace($tgUser);
    $tgUnread = \App\Support\Menu::unreadNotifications($tgUser);
    $tgNotifUrl = \App\Support\Menu::notificationsUrl();
    $tgAdminUrl = \App\Support\Menu::adminUrl($tgUser);
    $tgAccountUrl = \App\Support\Menu::accountUrl($tgUser);
    $tgLangUrl = \App\Support\Menu::languageUrl();
    $tgRoleLabels = ['admin' => __('Rédaction en chef'), 'manager' => __('Gestion'), 'reviewer' => __('Évaluateur'), 'author' => __('Auteur')];
    $tgRoles = collect($tgRoleLabels)->filter(fn ($label, $role) => $tgUser->hasRole($role))->values()->implode(' · ');
@endphp

<body class="tg-v2 tg-admin tg-espace">
    @include('v2.partials.admin-icons')
    <a class="tg-skip" href="#tg-main">@lang('Aller au contenu')</a>

    <header class="tg-ad-top">
        <button type="button" class="tg-ad-burger" id="tgAdminMenuBtn" aria-controls="tg-ad-side" aria-expanded="false">
            <svg class="tg-ico" aria-hidden="true"><use href="#tg-i-menu" /></svg> @lang('Menu')
        </button>
        <a class="tg-ad-brand" href="{{ route('espace.dashboard') }}">
            <img src="{{ asset('assets/images/logo-templates/logo.png') }}" alt="" width="36" height="28">
            <span>Tɩ́ɩ́ŋá <small>@lang('Espace')</small></span>
        </a>
        @if ($tgAdminUrl)
            <a class="tg-ad-viewsite" href="{{ $tgAdminUrl }}">@lang('Administration')</a>
        @endif
        <a class="tg-ad-viewsite" href="{{ route('home') }}">@lang('Voir le site')
            <svg class="tg-ico" aria-hidden="true"><use href="#tg-i-external" /></svg></a>

        @if ($tgNotifUrl)
            <a class="tg-ad-bell" href="{{ $tgNotifUrl }}" id="tgBell">
                <svg class="tg-ico" aria-hidden="true"><use href="#tg-i-bell" /></svg><span class="tg-ad-bell-label">@lang('Notifications')</span>
                @if ($tgUnread > 0)
                    <span class="tg-ad-badge" aria-label="{{ __(':count non lues', ['count' => $tgUnread]) }}">{{ $tgUnread }}</span>
                @endif
            </a>
        @else
            <span class="tg-ad-bell" id="tgBell">
                <svg class="tg-ico" aria-hidden="true"><use href="#tg-i-bell" /></svg><span class="tg-ad-bell-label">@lang('Notifications')</span>
                @if ($tgUnread > 0)
                    <span class="tg-ad-badge" aria-label="{{ __(':count non lues', ['count' => $tgUnread]) }}">{{ $tgUnread }}</span>
                @endif
            </span>
        @endif

        <details class="tg-ad-usermenu">
            <summary>
                <span class="tg-ad-who"><b>{{ $tgUser->fullName() }}</b>{{ $tgRoles }}</span>
            </summary>
            <ul>
                @if ($tgAccountUrl)
                    <li><a href="{{ $tgAccountUrl }}">@lang('Mon compte')</a></li>
                @endif
                @if ($tgLangUrl)
                    <li><a href="{{ $tgLangUrl }}" rel="nofollow" hreflang="{{ \App\Support\Locale::other() }}" lang="{{ \App\Support\Locale::other() }}">{{ \App\Support\Locale::other() === 'en' ? 'English' : 'Français' }}</a></li>
                @endif
                <li><a href="{{ route('logout') }}">@lang('Déconnexion')</a></li>
            </ul>
        </details>
    </header>

    <div class="tg-ad-shell">
        <nav id="tg-ad-side" class="tg-ad-side" aria-label="@lang('Espace')">
            @foreach ($tgGroups as $tgGroup)
                @if ($tgGroup['title'])
                    <h2>{{ $tgGroup['title'] }}</h2>
                @endif
                <ul>
                    @foreach ($tgGroup['items'] as $tgItem)
                        <li><a href="{{ $tgItem['url'] }}" aria-current="{{ $tgItem['active'] ? 'page' : 'false' }}">{{ $tgItem['label'] }}</a></li>
                    @endforeach
                </ul>
            @endforeach
            <ul class="tg-ad-side-user">
                <li><a href="{{ route('home') }}">@lang('Voir le site')</a></li>
                @if ($tgAdminUrl)
                    <li><a href="{{ $tgAdminUrl }}">@lang('Administration')</a></li>
                @endif
                @if ($tgAccountUrl)
                    <li><a href="{{ $tgAccountUrl }}">@lang('Mon compte')</a></li>
                @endif
                @if ($tgLangUrl)
                    <li><a href="{{ $tgLangUrl }}" rel="nofollow" hreflang="{{ \App\Support\Locale::other() }}" lang="{{ \App\Support\Locale::other() }}">{{ \App\Support\Locale::other() === 'en' ? 'English' : 'Français' }}</a></li>
                @endif
                <li><a href="{{ route('logout') }}">@lang('Déconnexion')</a></li>
            </ul>
        </nav>

        <main id="tg-main" class="tg-ad-main">
            @if (session('success'))
                <div class="tg-ad-flash" role="status">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="tg-ad-alert" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('web-content')
        </main>
    </div>

    <script src="{{ asset_v('assets/js/vendor/jquery-3.3.1.min.js') }}"></script>
    <script src="{{ asset_v('assets/js/custom/sweetalert2.min.js') }}"></script>
    <script src="{{ asset_v('assets/js/custom/axios.min.js') }}"></script>
    <script src="{{ asset_v('app-js/modules.js') }}"></script>
    <script src="{{ asset_v('assets/js/v2/admin.js') }}"></script>
    @stack('js')
</body>

</html>
