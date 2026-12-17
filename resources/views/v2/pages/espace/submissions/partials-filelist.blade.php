@if ($files->isNotEmpty())
    <ul class="tg-sb-files">
        @foreach ($files as $f)
            <li>
                <a href="{{ route('espace.submissions.files.download', $f) }}">{{ $f->original_name }}</a>
                <small>{{ $f->versionLabel() ? $f->versionLabel().' · ' : '' }}{{ $f->sizeLabel() }}</small>
                @if (! empty($deletable))
                    <button class="tg-btn tg-btn-outline tg-btn-sm" type="submit" form="del-file-{{ $f->id }}" aria-label="Supprimer {{ $f->original_name }}">@lang('Supprimer')</button>
                @endif
            </li>
        @endforeach
    </ul>
@endif
