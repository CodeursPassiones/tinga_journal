@props(['items' => []])
{{-- $items : liste de ['label' => ..., 'url' => ...] ; le dernier element est la page courante (url ignoree). --}}
<nav class="tg-breadcrumb" aria-label="{{ __('Fil d\'Ariane') }}">
    <ol>
        @foreach ($items as $item)
            @if ($loop->last || empty($item['url']))
                <li><span aria-current="page">{{ $item['label'] }}</span></li>
            @else
                <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
            @endif
        @endforeach
    </ol>
</nav>
