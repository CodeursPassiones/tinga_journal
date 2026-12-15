@props(['title' => null, 'meta' => null, 'badge' => null, 'href' => null])
<article {{ $attributes->merge(['class' => 'tg-card']) }}>
    @if ($badge)
        <x-tg.badge>{{ $badge }}</x-tg.badge>
    @endif
    @if ($title)
        <h3 class="tg-card-title">
            @if ($href)<a href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif
        </h3>
    @endif
    @if ($meta)
        <p class="tg-card-meta">{{ $meta }}</p>
    @endif
    {{ $slot }}
</article>
