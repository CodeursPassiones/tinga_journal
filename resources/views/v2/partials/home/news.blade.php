{{-- Accueil : 3 dernières actualités publiées. Variable : $news (collection de News). Bloc absent si vide. --}}
@if (! empty($news) && $news->isNotEmpty() && Route::has('v2.news.show'))
    <h2 class="tg-sec" style="margin-top: 34px">@lang('Actualités récentes')</h2>
    <ul class="tg-arts">
        @foreach ($news as $item)
            @php($date = $item->published_at ?? $item->created_at)
            <li class="tg-arts-noimg">
                <div>
                    <h3 class="tg-art-title"><a href="{{ route('v2.news.show', $item->slug) }}">{{ $item->title }}</a></h3>
                    <p class="tg-art-meta">{{ $item->categoryLabel() }} · {{ $date->translatedFormat('j F Y') }}</p>
                </div>
            </li>
        @endforeach
    </ul>
    @if (Route::has('v2.news.index'))<a class="tg-more" href="{{ route('v2.news.index') }}">@lang('Toutes les actualités')</a>@endif
@endif
