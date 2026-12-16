@extends('v2.pages.admin.base')
@section('title', 'Documents - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('admin-content')
    <h1>Documents</h1>
    <p class="tg-ad-lead">Fichiers téléchargeables de la page « Instructions ».</p>
    @include('v2.pages.admin.partials.flash')
    <p><a class="tg-btn tg-btn-primary" href="{{ route('admin.documents.create') }}">Ajouter un document</a></p>
    @if ($documents->isEmpty())
        <p class="tg-ad-empty">Aucun document.</p>
    @else
        <ul class="tg-ad-list">
            @foreach ($documents as $d)
                <li>
                    <div class="tg-ad-item">
                        <h3>{{ $d->label }}</h3>
                        <small>{{ \App\Models\Document::CATEGORIES[$d->category] ?? $d->category }} · {{ strtoupper(pathinfo($d->path, PATHINFO_EXTENSION)) }}@if ($d->size), {{ number_format($d->size / 1048576, 2, ',', ' ') }} Mo @endif · ordre {{ $d->position }}</small>
                    </div>
                    <div class="tg-ad-actions">
                        <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ Storage::disk('public')->url($d->path) }}" download>Télécharger</a>
                        <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('admin.documents.edit', $d) }}" aria-label="Modifier {{ $d->label }}">Modifier</a>
                        <form method="post" action="{{ route('admin.documents.destroy', $d) }}" class="tg-ad-inline" onsubmit="return confirm('Supprimer ce document ?');">
                            @csrf
                            <button type="submit" class="tg-btn tg-btn-danger tg-btn-sm" aria-label="Supprimer {{ $d->label }}">Supprimer</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
