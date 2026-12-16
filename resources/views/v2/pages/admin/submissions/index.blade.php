@extends('v2.pages.admin.base')
@section('title', 'Circuit éditorial - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('admin-content')
    @php
        $qs = fn (array $extra = []) => array_filter(['discipline' => $disciplineId] + $extra);
    @endphp
    <h1>Circuit éditorial</h1>
    <p class="tg-ad-lead">Soumissions reçues, par étape. Objectif : {{ config('tinga.workflow.stage_days') }} jours par étape.</p>

    <ul class="tg-wf-tabs" aria-label="Étapes">
        <li><a href="{{ route('admin.submissions.index', $qs()) }}" @if (! $stage && ! $onlyLate) aria-current="page" @endif>Toutes <b>{{ $total }}</b></a></li>
        @foreach (\App\Models\Submission::STAGES as $code => $label)
            <li><a href="{{ route('admin.submissions.index', $qs(['etape' => $code])) }}" @if ($stage === $code && ! $onlyLate) aria-current="page" @endif>{{ $label }} <b>{{ $counts[$code] ?? 0 }}</b></a></li>
        @endforeach
        <li><a href="{{ route('admin.submissions.index', $qs(['retard' => 1])) }}" @if ($onlyLate) aria-current="page" @endif>En retard <b>{{ $lateCount }}</b></a></li>
    </ul>

    <div class="tg-ad-toolbar">
        <form method="GET" action="{{ route('admin.submissions.index') }}">
            @if ($stage)<input type="hidden" name="etape" value="{{ $stage }}">@endif
            @if ($onlyLate)<input type="hidden" name="retard" value="1">@endif
            <div class="tg-field">
                <label class="tg-label" for="f-discipline">Discipline</label>
                <select name="discipline" id="f-discipline" class="tg-input">
                    <option value="">Toutes</option>
                    @foreach ($disciplines as $id => $name)
                        <option value="{{ $id }}" @selected($disciplineId === $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tg-btn tg-btn-outline">Filtrer</button>
        </form>
    </div>

    @if ($submissions->isEmpty())
        <p class="tg-ad-empty">Aucune soumission.</p>
    @else
        <div class="tg-sb-wrap">
            <div class="tg-ad-tablewrap">
            <table class="tg-sb-table">
                <caption class="tg-sr-only">Soumissions reçues</caption>
                <thead><tr><th scope="col">Matricule</th><th scope="col">Titre et auteur</th><th scope="col">Discipline</th><th scope="col">Étape</th><th scope="col">Depuis</th><th scope="col"><span class="tg-sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($submissions as $s)
                    @php $level = in_array($s->stage, \App\Models\Submission::ACTIVE_STAGES, true) ? $s->delayLevel() : 'ok'; @endphp
                    <tr>
                        <td class="tg-sb-mat">{{ $s->matricule }}</td>
                        <td><a href="{{ route('admin.submissions.show', $s) }}">{{ $s->title }}</a><br><small>{{ $s->author->fullName() }}</small></td>
                        <td>{{ $s->discipline?->name ?? '-' }}</td>
                        <td><span class="tg-st tg-st-{{ $s->stageColor() }}">{{ $s->stageLabel() }}</span></td>
                        <td><span class="tg-wf-days is-{{ $level }}">{{ $s->daysInStage() }} j @if ($level === 'late') <span class="tg-sr-only">(en retard)</span>@endif</span></td>
                        <td><a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('admin.submissions.show', $s) }}">Ouvrir</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
</div>
        </div>
        {{ $submissions->links('v2.partials.pagination') }}
    @endif
@endsection
