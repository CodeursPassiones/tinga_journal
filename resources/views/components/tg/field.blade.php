@props(['name', 'label', 'type' => 'text', 'as' => 'input', 'options' => [], 'value' => null, 'help' => null])
@php
    $id = $attributes->get('id', 'tg-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $name));
    $hasError = isset($errors) && $errors->has($name);
    $describedBy = trim(($hasError ? $id . '-error ' : '') . ($help ? $id . '-help' : ''));
    $current = old($name, $value);
    // « coauthors.0.name » (notation à points de Laravel) → « coauthors[0][name] » pour que PHP reçoive un tableau.
    $htmlName = str_contains($name, '.') ? preg_replace('/\.([^.]+)/', '[$1]', $name) : $name;
    $common = [
        'id' => $id,
        'name' => $htmlName,
        'class' => 'tg-input',
        'aria-invalid' => $hasError ? 'true' : null,
        'aria-describedby' => $describedBy ?: null,
    ];
@endphp
<div class="tg-field">
    <label class="tg-label" for="{{ $id }}">{{ $label }}</label>
    @if ($as === 'textarea')
        <textarea {{ $attributes->except('id')->merge($common) }}>{{ $current }}</textarea>
    @elseif ($as === 'select')
        <select {{ $attributes->except('id')->merge($common) }}>
            @foreach ($options as $optValue => $optLabel)
                <option value="{{ $optValue }}" @selected((string) $current === (string) $optValue)>{{ $optLabel }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $type }}" @if ($type !== 'password') value="{{ $current }}" @endif {{ $attributes->except('id')->merge($common) }}>
    @endif
    @if ($help)
        <p class="tg-help" id="{{ $id }}-help">{{ $help }}</p>
    @endif
    @if ($hasError)
        <p class="tg-error" id="{{ $id }}-error" role="alert">{{ $errors->first($name) }}</p>
    @endif
</div>
