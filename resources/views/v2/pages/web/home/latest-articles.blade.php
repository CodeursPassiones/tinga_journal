@php
    $tgRecent = $latestArticles->first() ?? collect();
@endphp
<h2 class="tg-sec">Publiés récemment</h2>
@if ($tgRecent->isEmpty())
    <p class="tg-muted">Aucun article publié pour le moment.</p>
@else
    <ul class="tg-arts">
        @foreach ($tgRecent as $article)
            <li>
                <img class="tg-art-img" src="{{ asset($article->image_path) }}" alt="" width="84" height="84" loading="lazy">
                <div>
                    <h3 class="tg-art-title"><a href="{{ route('web.articles.show', $article->id) }}">{{ $article->title }}</a></h3>
                    <p class="tg-art-meta">{{ $article->articleUsers->map(fn ($a) => $a->user->lastname)->implode(', ') }}</p>
                    <p class="tg-art-abs">{{ Str::limit($article->abstract, 170) }}</p>
                </div>
            </li>
        @endforeach
    </ul>
    <a class="tg-more" href="{{ route('web.articles.list') }}">Voir tous les articles</a>
@endif
