@extends('v2.espace')
@section('title', 'Mes évaluations - Tɩ́ɩ́ŋá')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/v2/circuit.css') }}">
@endsection
@section('web-content')
    <h1>Mes évaluations</h1>
    <p class="tg-ad-lead">Évaluation en double aveugle : l'identité des auteurs ne vous est jamais communiquée.</p>

    @php
        $groups = [
            ['Invitations en attente', $invitations, 'Aucune invitation en attente.'],
            ['Évaluations à rendre', $todo, 'Aucune évaluation à rendre.'],
            ['Évaluations rendues', $done, 'Aucune évaluation rendue.'],
            ['Invitations déclinées', $declined, null],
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
                    <table class="tg-sb-table">
                        <caption class="tg-sr-only">{{ $title }}</caption>
                        <thead><tr><th scope="col">Référence</th><th scope="col">Titre</th><th scope="col">Échéance</th><th scope="col">Statut</th></tr></thead>
                        <tbody>
                        @foreach ($items as $a)
                            <tr>
                                <td class="tg-sb-mat">{{ $a->submission->matricule }}</td>
                                <td><a href="{{ route('espace.reviews.show', $a) }}">{{ $a->submission->title }}</a></td>
                                <td>{{ $a->due_at?->translatedFormat('j F Y') ?? '-' }}@if ($a->isLate()) <span class="tg-wf-days is-late">En retard</span>@endif</td>
                                <td><span class="tg-st tg-st-blue">{{ $a->statusLabel() }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach
@endsection
