{{-- Balises SEO communes à l'ancien layout (base) et au nouveau (v2.base). Issues #1, #2 et #13. --}}
    <title>@yield('title', 'Tɩ́ɩ́ŋá - Revue Langues, Littératures, Arts et Culture')</title>
    <meta name="description" content="@yield('description', 'Tɩ́ɩ́ŋá, revue scientifique du Laboratoire Langues, Littératures et Développement (LaLD) : articles et numéros en langues, littératures, arts et culture.')">
    <meta name="keywords" content="@yield('keywords', 'tinga, revue tinga, 2LAC, lald, laboratoire langues, langues, littérature')">
    <meta name="robots" content="@yield('robots', 'index,follow,max-image-preview:large')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta property="og:site_name" content="Tɩ́ɩ́ŋá">
    <meta property="og:locale" content="{{ \App\Support\Design::enabled() && app()->getLocale() === 'en' ? 'en_US' : 'fr_FR' }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'Tɩ́ɩ́ŋá - Revue Langues, Littératures, Arts et Culture')">
    <meta property="og:description" content="@yield('description', 'Tɩ́ɩ́ŋá, revue scientifique du Laboratoire Langues, Littératures et Développement (LaLD).')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:image" content="@yield('og_image', asset('assets/images/logo.png'))">
    <meta name="twitter:card" content="summary">

    @stack('head')
