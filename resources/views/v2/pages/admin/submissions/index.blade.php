@extends('v2.pages.admin.base')
@section('title', 'Soumissions reçues - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/soumission.css') }}">
@endsection
@section('admin-content')
    <h1>Soumissions reçues</h1>
    <p class="tg-ad-lead">Lecture seule. Le circuit éditorial complet arrive avec le lot suivant.</p>
    <div class="tg-ad-toolbar">
        <form method="GET" action="{{ route('admin.submissions.index') }}">
            <div class="tg-field">
                <label class="tg-label" for="f-etape">Étape</label>
                <select name="etape" id="f-etape" class="tg-input">
                    <option value="">Toutes</option>
                    @foreach (\App\Models\Submission::STAGES as $code => $label)
                        <option value="{{ $code }}" @selected($stage === $code)>{{ $label }}</option>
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
            <table class="tg-sb-table">
                <thead><tr><th scope="col">Matricule</th><th scope="col">Titre et auteur</th><th scope="col">Discipline</th><th scope="col">Reçue le</th><th scope="col">Étape</th><th scope="col">Fichiers</th></tr></thead>
                <tbody>
                @foreach ($submissions as $s)
                    <tr>
                        <td class="tg-sb-mat">{{ $s->matricule }}</td>
                        <td>{{ $s->title }}<br><small>{{ $s->author->fullName() }}</small></td>
                        <td>{{ $s->discipline?->name ?? '-' }}</td>
                        <td>{{ $s->submitted_at?->translatedFormat('j F Y') }}</td>
                        <td><span class="tg-st tg-st-{{ $s->stageColor() }}">{{ $s->stageLabel() }}</span></td>
                        <td>@foreach ($s->files as $f)<a href="{{ route('espace.submissions.files.download', $f) }}">{{ \App\Models\SubmissionFile::TYPES[$f->type] ?? $f->type }}</a>@if (! $loop->last)<br>@endif @endforeach</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $submissions->links('v2.partials.pagination') }}
    @endif
@endsection
