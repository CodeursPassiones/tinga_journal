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

    <link rel="stylesheet" href="{{ asset('assets/css/v2/tinga.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/site.css') }}">

    @yield('style')
</head>

<body class="tg-v2">
    <a class="tg-skip" href="#tg-main">@lang('Aller au contenu')</a>
    @include('v2.partials.header')
    @yield('banner')
    <main id="tg-main" tabindex="-1">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('web-content')
    </main>
    @include('v2.partials.footer')

    <script src="{{ asset('assets/js/vendor/jquery-3.3.1.js') }}"></script>
    <script src="{{ asset('assets/js/custom/sweetalert2.min.js') }}"></script>
    <script src="{{ asset('assets/js/custom/axios.min.js') }}"></script>
    <script src="{{ asset('app-js/modules.js') }}"></script>
    <script src="{{ asset('assets/js/v2/site.js') }}"></script>
    @stack('js')
</body>

</html>
