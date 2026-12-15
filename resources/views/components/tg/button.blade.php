@props(['variant' => 'primary', 'href' => null, 'type' => 'button'])
@php
    $variant = in_array($variant, ['primary', 'outline', 'link', 'disabled']) ? $variant : 'primary';
    $classes = 'tg-btn tg-btn-' . $variant;
@endphp
@if ($href && $variant !== 'disabled')
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@elseif ($variant === 'disabled')
    @if ($href)
        <a {{ $attributes->merge(['class' => $classes, 'aria-disabled' => 'true', 'role' => 'link']) }}>{{ $slot }}</a>
    @else
        <button type="{{ $type }}" disabled {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
    @endif
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
