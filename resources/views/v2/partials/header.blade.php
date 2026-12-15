{{-- Placeholder : en-tête minimal du design v2 (sera remplacé par les composants tg). --}}
<header class="tg-header" style="background:#14213d;color:#fff;padding:12px 24px;display:flex;align-items:center;gap:16px;flex-wrap:wrap">
    <a href="{{ route('home') }}" style="display:flex;align-items:center;gap:12px;color:inherit;text-decoration:none">
        <img src="{{ asset('assets/images/logo-templates/logo.png') }}" alt="Logo Tɩ́ɩ́ŋá" height="48">
        <span>
            <strong style="display:block;font-size:1.25rem">Tɩ́ɩ́ŋá</strong>
            <small>Revue Langues, Littératures, Arts et Culture</small>
        </span>
    </a>
    <nav aria-label="Navigation principale" style="margin-left:auto;display:flex;gap:16px;flex-wrap:wrap">
        <a href="{{ route('home') }}" style="color:inherit">Accueil</a>
        <a href="{{ route('web.administration.about') }}" style="color:inherit">À propos</a>
        <a href="{{ route('web.volumes.list') }}" style="color:inherit">Volumes</a>
        <a href="{{ route('web.instructions.normes') }}" style="color:inherit">Normes</a>
    </nav>
</header>
