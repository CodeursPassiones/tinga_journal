<ol class="tg-sb-steps" aria-label="@lang('Étapes de la soumission')">
    @foreach ($steps as $n => $label)
        <li @if ($n === $step) aria-current="step" @endif class="{{ $n < $step ? 'is-done' : '' }}">
            <b aria-hidden="true">{{ $n }}</b>
            @if ($submission->exists && $n !== $step)
                <a href="{{ route('espace.submissions.step', [$submission, $n]) }}">{{ $label }}</a>
            @else
                {{ $label }}
            @endif
        </li>
    @endforeach
</ol>
