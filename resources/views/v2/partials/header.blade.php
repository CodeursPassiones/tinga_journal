@php
    $tgNav = [
        ['label' => 'Accueil', 'url' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'La revue', 'url' => route('web.administration.about'), 'active' => request()->routeIs('web.administration.*')],
        ['label' => 'Articles', 'url' => route('web.articles.list'), 'active' => request()->routeIs('web.articles.*')],
        ['label' => 'Numéros', 'url' => route('web.volumes.list'), 'active' => request()->routeIs('web.volumes.*', 'web.issues.*')],
        ['label' => 'Auteurs', 'url' => route('web.instructions.normes'), 'active' => request()->routeIs('web.instructions.*')],
    ];
@endphp
<header class="tg-header">
    <div class="tg-topbar tg-on-nuit">
        <div class="tg-topbar-in">
            <span>Laboratoire Langues, Littératures et Développement (LaLD) · Université de Kara</span>
            <span class="tg-topbar-links">
                @guest
                    <a href="{{ route('login') }}">Connexion</a>
                @endguest
                @auth
                    <a href="{{ route('admin.articles.list') }}">Espace éditorial</a>
                    <a href="{{ route('logout') }}">Déconnexion</a>
                @endauth
            </span>
        </div>
    </div>

    <div class="tg-masthead">
        <a class="tg-brand" href="{{ route('home') }}">
            <img src="{{ asset('assets/images/logo-templates/logo.png') }}" alt="Logo de la revue Tɩ́ɩ́ŋá" width="64" height="49">
            <span>
                <span class="tg-brand-name">Tɩ́ɩ́ŋá</span>
                <span class="tg-brand-tag">Revue Langues, Littératures, Arts et Culture</span>
            </span>
        </a>
        <form class="tg-search" role="search" method="get" action="{{ route('web.articles.list') }}">
            <label class="tg-sr" for="tg-q-desktop">Rechercher dans la revue</label>
            <input id="tg-q-desktop" type="search" name="search" placeholder="Rechercher dans la revue" value="{{ request('search') }}">
            <button type="submit">OK</button>
        </form>
    </div>

    <div class="tg-navbar">
        <div class="tg-navbar-in">
            <button type="button" class="tg-burger" data-tg-burger aria-expanded="false" aria-controls="tg-nav">Menu</button>
            <nav class="tg-nav" id="tg-nav" aria-label="Navigation principale">
                @foreach ($tgNav as $item)
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </div>
    </div>
    <form class="tg-search tg-mobile-search" role="search" method="get" action="{{ route('web.articles.list') }}">
        <label class="tg-sr" for="tg-q-mobile">Rechercher dans la revue</label>
        <input id="tg-q-mobile" type="search" name="search" placeholder="Rechercher dans la revue" value="{{ request('search') }}">
        <button type="submit">OK</button>
    </form>
</header>
