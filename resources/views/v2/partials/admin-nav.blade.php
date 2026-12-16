{{-- Barre latérale de l'administration v2 : entrées calculées par App\Support\Menu::admin() (masquées tant que la route n'existe pas). --}}
<nav id="tg-ad-side" class="tg-ad-side" aria-label="Administration">
    @foreach (\App\Support\Menu::admin(auth()->user()) as $tgGroup)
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
        <li><a href="{{ route('home') }}">Voir le site</a></li>
        @if ($tgAccountUrl = \App\Support\Menu::accountUrl(auth()->user()))
            <li><a href="{{ $tgAccountUrl }}">Mon compte</a></li>
        @endif
        <li><a href="{{ route('logout') }}">Déconnexion</a></li>
    </ul>
</nav>
