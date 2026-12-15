@if ($latestIssues->isNotEmpty())
    <h2 class="tg-sec" style="margin-top: 34px">Numéros récents</h2>
    <ul class="tg-arts">
        @foreach ($latestIssues as $issue)
            <li class="tg-arts-noimg">
                <div>
                    <h3 class="tg-art-title">
                        <a href="{{ route('web.articles.list', ['issue_id' => $issue->id]) }}">Numéro {{ $issue->title }}</a>
                    </h3>
                    <p class="tg-art-meta">@formatDateOnly($issue->publication_date) · {{ $issue->articles->count() }} article(s)</p>
                </div>
            </li>
        @endforeach
    </ul>
@endif
