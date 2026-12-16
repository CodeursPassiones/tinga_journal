<li>
    <a class="tg-news-card" href="{{ route('v2.calls.show', $call->slug) }}">
        @if ($call->deadline)
            <div class="tg-news-date"><b>{{ $call->deadline->format('d') }}</b><span>{{ $call->deadline->translatedFormat('M Y') }}</span><span style="display:block;text-transform:none">@lang('date limite')</span></div>
        @endif
        <div class="tg-news-body">
            <span class="tg-tag {{ $call->isOpen() ? 'tg-tag-call' : 'tg-tag-closed' }}">{{ $call->isOpen() ? __('Ouvert') : __('Clos') }}</span>
            <h3>{{ $call->title }}</h3>
            @if ($call->theme)<p><strong>@lang('Thème :')</strong> {{ $call->theme }}</p>@endif
            @if ($call->summary)<p>{{ $call->summary }}</p>@endif
        </div>
    </a>
</li>
