<h3>@lang('Circuit par étape')</h3>
<ul class="tg-wf-tiles">
    @foreach ($staff['stages'] as $st)
        <li><b>{{ $st['count'] }}</b><a href="{{ route('admin.submissions.index', ['etape' => $st['code']]) }}">{{ $st['label'] }}</a></li>
    @endforeach
</ul>

<h3>{{ __('Soumissions en retard (plus de :days jours à la même étape)', ['days' => $staff['days']]) }}</h3>
@if ($staff['lateSubmissions']->isEmpty())
    <p class="tg-ad-empty">@lang('Aucune soumission en retard.')</p>
@else
    <ul class="tg-sb-latest">
        @foreach ($staff['lateSubmissions'] as $s)
            <li><a href="{{ route('admin.submissions.show', $s) }}">{{ $s->matricule }} : {{ $s->title }}</a>
                <span class="tg-st tg-st-{{ $s->stageColor() }}">{{ $s->stageLabel() }}</span>
                <small class="tg-wf-days is-late">{{ __(':count jours', ['count' => $s->daysInStage()]) }}</small></li>
        @endforeach
    </ul>
@endif

<h3>@lang('Évaluations en retard')</h3>
@if ($staff['lateReviews']->isEmpty())
    <p class="tg-ad-empty">@lang('Aucune évaluation en retard.')</p>
@else
    <ul class="tg-sb-latest">
        @foreach ($staff['lateReviews'] as $a)
            <li><a href="{{ route('admin.submissions.show', $a->submission_id) }}#evaluation-{{ $a->id }}">{{ $a->submission->matricule }} : {{ $a->reviewer->fullName() }}</a>
                <small class="tg-wf-days is-late">{{ __('échéance le :date', ['date' => $a->due_at->translatedFormat('j F Y')]) }}</small></li>
        @endforeach
    </ul>
@endif

<h3>@lang('Dernières activités')</h3>
@if ($staff['activity']->isEmpty())
    <p class="tg-ad-empty">@lang('Aucune activité.')</p>
@else
    <ul class="tg-sb-latest">
        @foreach ($staff['activity'] as $e)
            <li><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->translatedFormat('j F, H:i') }}</time>
                <a href="{{ route('admin.submissions.show', $e->submission_id) }}">{{ $e->submission->matricule }}</a> {{ $e->text }}</li>
        @endforeach
    </ul>
@endif
