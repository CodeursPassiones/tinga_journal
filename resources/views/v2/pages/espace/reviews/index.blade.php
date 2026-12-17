@extends('v2.espace')
@section('title', __('Mes évaluations') . ' - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    <h1>@lang('Mes évaluations')</h1>
    <p class="tg-ad-lead">@lang('Évaluation en double aveugle : l\'identité des auteurs ne vous est jamais communiquée.')</p>

    @php
        $multiRound = collect($invitations)->merge($todo)->merge($done)->merge($declined)->groupBy('submission_id')->filter(fn ($g) => $g->pluck('round')->unique()->count() > 1)->keys();
        $groups = [
            [__('Invitations en attente'), $invitations, __('Aucune invitation en attente.')],
            [__('Évaluations à rendre'), $todo, __('Aucune évaluation à rendre.')],
            [__('Évaluations rendues'), $done, __('Aucune évaluation rendue.')],
            [__('Invitations déclinées'), $declined, null],
        ];
    @endphp
    @foreach ($groups as $i => [$title, $items, $empty])
        @continue($items->isEmpty() && $empty === null)
        <section class="tg-wf-card" aria-labelledby="rv-{{ $i }}">
            <h2 id="rv-{{ $i }}">{{ $title }}</h2>
            @if ($items->isEmpty())
                <p class="tg-ad-empty">{{ $empty }}</p>
            @else
                <div class="tg-sb-wrap">
                    <div class="tg-ad-tablewrap">
                    <table class="tg-sb-table">
                        <caption class="tg-sr-only">{{ $title }}</caption>
                        <thead><tr><th scope="col">@lang('Référence')</th><th scope="col">@lang('Titre')</th><th scope="col">@lang('Échéance')</th><th scope="col">@lang('Statut')</th></tr></thead>
                        <tbody>
                        @foreach ($items as $a)
                            <tr>
                                <td class="tg-sb-mat">{{ $a->submission->matricule }}</td>
                                <td><a href="{{ route('espace.reviews.show', $a) }}">{{ $a->submission->title }}</a>@if ($multiRound->contains($a->submission_id)) <span class="tg-st tg-st-grey">{{ __('Tour :n', ['n' => $a->round]) }}</span>@endif</td>
                                <td>{{ $a->due_at?->translatedFormat('j F Y') ?? '-' }}@if ($a->isLate()) <span class="tg-wf-days is-late">@lang('En retard')</span>@endif</td>
                                <td><span class="tg-st tg-st-blue">{{ $a->statusLabel() }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
</div>
                </div>
            @endif
        </section>
    @endforeach
@endsection
