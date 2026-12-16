@if ($paginator->hasPages())
    <nav class="tg-pagination" aria-label="@lang('Pagination')">
        <ul>
            @if ($paginator->onFirstPage())
                <li><span class="tg-page-off">@lang('Précédent')</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev">@lang('Précédent')</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="tg-page-off">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="tg-page-current" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next">@lang('Suivant')</a></li>
            @else
                <li><span class="tg-page-off">@lang('Suivant')</span></li>
            @endif
        </ul>
    </nav>
@endif
