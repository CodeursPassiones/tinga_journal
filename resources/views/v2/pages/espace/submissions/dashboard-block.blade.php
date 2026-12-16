@if (Route::has('espace.submissions.create'))
    <p><a class="tg-btn tg-btn-primary" href="{{ route('espace.submissions.create') }}">@lang('Nouvelle soumission')</a></p>
@endif
@if (! empty($mine) && $mine->isNotEmpty())
    <h3>@lang('Dernières soumissions')</h3>
    <ul class="tg-sb-latest">
        @foreach ($mine as $item)
            <li>
                <a href="{{ route('espace.submissions.show', $item) }}">{{ $item->title ?: __('Sans titre') }}</a>
                <span class="tg-st tg-st-{{ $item->stageColor() }}">{{ $item->stageLabel() }}</span>
                <small>{{ $item->matricule ?: __('Brouillon') }} · {{ $item->updated_at->translatedFormat('j F Y') }}</small>
            </li>
        @endforeach
    </ul>
    <p><a href="{{ route('espace.submissions.index') }}">@lang('Toutes mes soumissions')</a></p>
@else
    <p class="tg-ad-empty">@lang('Vous n\'avez pas encore de soumission.')</p>
@endif
