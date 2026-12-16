<!doctype html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.seo-head')
    @include('v2.partials.hreflang')
    <link rel="apple-touch-icon" href="{{ asset('assets/apple-touch-icon.png') }}">
    <link rel="icon" href="{{ asset('assets/images/favicon.png') }}" type="image/x-icon">

    <link rel="stylesheet" href="{{ asset_v('assets/css/v2/tinga.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/v2/auth.css') }}">

    @yield('style')
</head>

<body class="tg-v2 tg-auth">
    <header class="tg-auth-header">
        <div class="tg-auth-header-in">
            <a class="tg-auth-brand" href="{{ route('home') }}">
                <img src="{{ asset('assets/images/logo-templates/logo.png') }}" alt="" width="56" height="43">
                <span>
                    <span class="tg-auth-name">Tɩ́ɩ́ŋá</span>
                    <span class="tg-auth-tagline">@lang('Revue Langues, Littératures, Arts et Culture')</span>
                </span>
            </a>
            <a class="tg-auth-back" href="{{ route('home') }}">@lang('Retour au site de la revue')</a>
            @if ($tgLangUrl = \App\Support\Menu::languageUrl())
                <a class="tg-auth-back" href="{{ $tgLangUrl }}" rel="nofollow" hreflang="{{ \App\Support\Locale::other() }}" lang="{{ \App\Support\Locale::other() }}">{{ \App\Support\Locale::other() === 'en' ? 'English' : 'Français' }}</a>
            @endif
        </div>
    </header>

    <main id="tg-main" class="tg-auth-main">
        @yield('web-content')
    </main>

    <footer class="tg-auth-footer">
        <span>@lang('Laboratoire LaLD · Université de Kara')</span>
        <span>ISSN 3078-3992</span>
    </footer>

    <script src="{{ asset_v('assets/js/vendor/jquery-3.3.1.min.js') }}"></script>
    <script src="{{ asset_v('assets/js/custom/sweetalert2.min.js') }}"></script>
    <script src="{{ asset_v('assets/js/custom/axios.min.js') }}"></script>
    <script src="{{ asset_v('app-js/modules.js') }}"></script>
    @stack('js')
</body>

</html>
