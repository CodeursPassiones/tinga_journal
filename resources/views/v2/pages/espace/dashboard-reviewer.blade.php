<h3>@lang('Invitations en attente')</h3>
@if ($reviewer['invitations']->isEmpty())
    <p class="tg-ad-empty">@lang('Aucune invitation en attente.')</p>
@else
    <ul class="tg-sb-latest">
        @foreach ($reviewer['invitations'] as $a)
            <li><a href="{{ route('espace.reviews.show', $a) }}">{{ $a->submission->matricule }} : {{ $a->submission->title }}</a>
                <small>{{ __('réponse attendue, échéance :date', ['date' => $a->due_at?->translatedFormat('j F Y') ?? __('non fixée')]) }}</small></li>
        @endforeach
    </ul>
@endif
<h3>@lang('Évaluations à rendre')</h3>
@if ($reviewer['todo']->isEmpty())
    <p class="tg-ad-empty">@lang('Aucune évaluation à rendre.')</p>
@else
    <ul class="tg-sb-latest">
        @foreach ($reviewer['todo'] as $a)
            <li><a href="{{ route('espace.reviews.show', $a) }}">{{ $a->submission->matricule }} : {{ $a->submission->title }}</a>
                <small class="tg-wf-days @if ($a->isLate()) is-late @endif">{{ __('échéance :date', ['date' => $a->due_at?->translatedFormat('j F Y') ?? __('non fixée')]) }}</small></li>
        @endforeach
    </ul>
@endif
<p><a href="{{ route('espace.reviews.index') }}">@lang('Toutes mes évaluations')</a></p>
