<section class="tg-welcome" aria-labelledby="tg-welcome-title">
    <div class="tg-welcome-in">
        <img src="{{ asset('assets/images/welcomeimg/img-02.jpg') }}" alt="" width="220" height="150">
        <div>
            <h2 id="tg-welcome-title">@lang('Bienvenue sur la Revue Langues, Littératures, Arts et Culture (2LAC)')</h2>
            <p class="tg-subtitle">@lang('Découvrez les dernières recherches')</p>
            <p>@lang('Nous vous invitons à explorer les recherches les plus récentes. Nos publications offrent des aperçus précieux et des analyses approfondies dans divers domaines. Profitez d\'une lecture enrichissante et restez informé des dernières avancées littéraires.')</p>
            <x-tg.button variant="outline" :href="route('web.articles.list')">@lang('En savoir plus')</x-tg.button>
        </div>
    </div>
</section>
