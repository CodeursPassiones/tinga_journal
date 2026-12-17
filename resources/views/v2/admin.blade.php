<!doctype html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.seo-head')
    <link rel="apple-touch-icon" href="{{ asset('assets/apple-touch-icon.png') }}">
    <link rel="icon" href="{{ asset('assets/images/favicon.png') }}" type="image/x-icon">

    <link rel="stylesheet" href="{{ asset_v('assets/css/v2/tinga.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/css/v2/admin.css') }}">

    @yield('style')
</head>

<body class="tg-v2 tg-admin">
    @include('v2.partials.admin-icons')
    <a class="tg-skip" href="#tg-main">Aller au contenu</a>

    <header class="tg-ad-top">
        <button type="button" class="tg-ad-burger" id="tgAdminMenuBtn" aria-controls="tg-ad-side" aria-expanded="false">
            <svg class="tg-ico" aria-hidden="true"><use href="#tg-i-menu" /></svg> Menu
        </button>
        <a class="tg-ad-brand" href="{{ route('admin.articles.list') }}">
            <img src="{{ asset('assets/images/logo-templates/logo.png') }}" alt="" width="36" height="28">
            <span>Tɩ́ɩ́ŋá <small>Administration</small></span>
        </a>
        <a class="tg-ad-viewsite" href="{{ route('home') }}">Voir le site
            <svg class="tg-ico" aria-hidden="true"><use href="#tg-i-external" /></svg></a>
        @auth
            <div class="tg-ad-who">
                <b>{{ auth()->user()->firstname . ' ' . auth()->user()->lastname }}</b>
                {{ auth()->user()->getRoleNames()->first() }}
            </div>
        @endauth
    </header>

    <div class="tg-ad-shell">
        @auth
            @include('v2.partials.admin-nav')
        @endauth

        <main id="tg-main" class="tg-ad-main">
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
