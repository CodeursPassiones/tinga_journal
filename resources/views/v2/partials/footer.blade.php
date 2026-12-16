<footer class="tg-footer">
    <div class="tg-footer-grid">
        <div>
            <div class="tg-footer-brand">
                <img src="{{ asset('assets/images/logo-templates/logo.png') }}" alt="" width="47" height="36">
                <span>Tɩ́ɩ́ŋá</span>
            </div>
            <p>Revue Langues, Littératures, Arts et Culture (2LAC), initiée par le Laboratoire Langues, Littératures et Développement (LaLD), Université de Kara.</p>
            <p>ISSN 3078-3992 · <a href="mailto:tiingalald@gmail.com">tiingalald@gmail.com</a></p>
        </div>
        <div>
            <h2>La revue</h2>
            <ul>
                <li><a href="{{ route('web.administration.about') }}">Qui sommes-nous ?</a></li>
                <li><a href="{{ route('web.administration.redaction') }}">Comité de rédaction</a></li>
                <li><a href="{{ route('web.administration.gestion') }}">Comité de gestion</a></li>
                <li><a href="{{ route('web.administration.scientifique') }}">Comité scientifique et de lecture</a></li>
            </ul>
        </div>
        <div>
            <h2>Publications</h2>
            <ul>
                <li><a href="{{ route('web.articles.list') }}">Articles récents</a></li>
                <li><a href="{{ route('web.volumes.list') }}">Archives par décennie</a></li>
                <li><a href="{{ route('web.instructions.normes') }}">Normes éditoriales</a></li>
                <li><a href="{{ route('web.instructions.rapporteurs') }}">Instructions aux rapporteurs</a></li>
            </ul>
        </div>
        <div>
            <h2>Accès</h2>
            <ul>
                @foreach (\App\Support\Menu::footerAccess(auth()->user()) as $tgLink)
                    <li><a href="{{ $tgLink['url'] }}">{{ $tgLink['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2>Nous joindre</h2>
            <p>Laboratoire Langues, Littératures et Développement (LaLD), Université de Kara</p>
            <p>
                <a href="tel:+22892181969">(+228) 92 18 19 69</a><br>
                <a href="tel:+22890007145">(+228) 90 00 71 45</a><br>
                <a href="tel:+22890122337">(+228) 90 12 23 37</a>
            </p>
        </div>
    </div>
    <div class="tg-footer-base">
        <div class="tg-footer-base-in">
            <span>© {{ date('Y') }} Tɩ́ɩ́ŋá. Tous droits réservés.</span>
            @if (\App\Support\Menu::url('v2.legal.terms') || \App\Support\Menu::url('v2.legal.privacy'))
                <span class="tg-footer-legal">
                    @if ($tgTerms = \App\Support\Menu::url('v2.legal.terms'))<a href="{{ $tgTerms }}">Conditions d'utilisation</a>@endif
                    @if ($tgPrivacy = \App\Support\Menu::url('v2.legal.privacy'))<a href="{{ $tgPrivacy }}">Confidentialité</a>@endif
                </span>
            @endif
        </div>
    </div>
</footer>
