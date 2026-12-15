{{-- Barre latérale de l'administration v2 : mêmes liens que partials/aside.blade.php (design actuel). --}}
@php
    $tgCurrent = fn (string $pattern) => Request::is($pattern) ? 'page' : 'false';
@endphp
<nav id="tg-ad-side" class="tg-ad-side" aria-label="Administration">
    <h2>Articles</h2>
    <ul>
        <li><a href="{{ route('admin.articles.list', 'SUBMITTED') }}" aria-current="{{ $tgCurrent('admin/articles/list/SUBMITTED') }}">Articles en attente</a></li>
        <li><a href="{{ route('admin.articles.list') }}" aria-current="{{ $tgCurrent('admin/articles/list') }}">Brouillons</a></li>
        <li><a href="{{ route('admin.articles.list', 'PUBLISHED') }}" aria-current="{{ $tgCurrent('admin/articles/list/PUBLISHED') }}">Articles publiés</a></li>
    </ul>
    <h2>Gestion</h2>
    <ul>
        <li><a href="{{ route('admin.users.list') }}" aria-current="{{ $tgCurrent('admin/users/list') }}">Utilisateurs</a></li>
        <li><a href="{{ route('admin.disciplines.list') }}" aria-current="{{ $tgCurrent('admin/disciplines/list') }}">Disciplines</a></li>
        <li><a href="{{ route('admin.volumes.list') }}" aria-current="{{ $tgCurrent('admin/volumes/list') }}">Volumes</a></li>
    </ul>
    <h2>Compte</h2>
    <ul>
        <li><a href="{{ route('admin.account.settings') }}" aria-current="{{ $tgCurrent('admin/account/settings') }}">Paramètres du compte</a></li>
        <li><a href="{{ route('logout') }}">Déconnexion</a></li>
    </ul>
</nav>
