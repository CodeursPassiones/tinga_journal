<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tɩ́ɩ́ŋá')</title>
    <meta name="description" content="@yield('description', 'les dernières revues littéraires')">
    <meta name="keywords" content="@yield('keywords', 'tinga, revue tinga,2LAC,lald,laboratoire langues,langues, littérature,')">
    <link rel="apple-touch-icon" href="{{ asset('assets/apple-touch-icon.png') }}">
    <link rel="icon" href="{{ asset('assets/images/favicon.png') }}" type="image/x-icon">

    <link rel="stylesheet" href="{{ asset('assets/css/v2/tinga.css') }}">

    @yield('style')
</head>

<body class="tg-v2">
    @include('v2.partials.header')
    @yield('banner')
    <main id="tg-main">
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
    @stack('js')
</body>

</html>
