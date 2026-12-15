@extends(tg_layout('base'))
@section('banner')
    <section class="tg-hero tg-on-nuit" style="background-image: url('{{ asset('assets/images/welcomeimg/img-01.jpg') }}')">
        <div class="tg-hero-in">
            <div class="tg-hero-txt">
                <span class="tg-eyebrow">Revue scientifique · ISSN 3078-3992</span>
                <h1>Tɩ́ɩ́ŋá</h1>
                <p class="tg-subtitle">Langues, Littératures, Arts et Culture</p>
                <p class="tg-lead">Revue du Laboratoire Langues, Littératures et Développement (LaLD), Université de Kara. Langues, littératures, linguistique, arts, communication et culture.</p>
                <div class="tg-hero-cta">
                    @if ($lastArticle)
                        <a class="tg-btn tg-btn-light" href="{{ route('web.articles.show', $lastArticle->id) }}">Dernière publication</a>
                    @endif
                    <a class="tg-btn tg-btn-ghost" href="{{ route('web.articles.list') }}">Tous les articles</a>
                </div>
            </div>
        </div>
    </section>
@endsection
@section('web-content')
    @include('v2.pages.web.home.salutation')

    <div class="tg-wrap">
        <div class="tg-layout-home">
            <nav class="tg-side tg-home-menu" aria-label="Rubriques de la revue">
                <h2 class="tg-sec">Numéros</h2>
                <ul>
                    <li><a href="{{ route('web.volumes.list') }}">Archives par décennie</a></li>
                    <li><a href="{{ route('web.articles.list') }}">Articles récents</a></li>
                </ul>
                @include('v2.partials.subnav-links')
            </nav>

            <div>
                @if ($lastArticle)
                    <h2 class="tg-sec">Dernière publication</h2>
                    <div class="tg-featured">
                        <a class="tg-cover" href="{{ route('web.articles.show', $lastArticle->id) }}" tabindex="-1" aria-hidden="true">
                            <img src="{{ asset($lastArticle->image_path) }}" alt="">
                        </a>
                        <div>
                            <div class="tg-art-meta">@formatDateOnly($lastArticle->publication_date)</div>
                            <h3><a href="{{ route('web.articles.show', $lastArticle->id) }}">{{ Str::limit($lastArticle->title, 125) }}</a></h3>
                            <p>{{ Str::limit($lastArticle->abstract, 250) }}</p>
                            <a href="{{ route('web.articles.show', $lastArticle->id) }}">Lire la suite</a>
                        </div>
                    </div>
                @endif

                @include('v2.pages.web.home.latest-articles')
                @include('v2.pages.web.home.lates-issues')
            </div>

            @include('v2.partials.aside')
        </div>
    </div>
@endsection
