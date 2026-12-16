@extends('v2.pages.admin.base')
@section('title', 'Comités - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('admin-content')
    <h1>Comités</h1>
    <p class="tg-ad-lead">Membres affichés sur la page « La revue ». L'ordre croissant détermine l'affichage.</p>
    @include('v2.pages.admin.partials.flash')
    @foreach ($committees as $committee)
        <section class="tg-ad-panel" aria-labelledby="c-{{ $committee->id }}">
            <h2 id="c-{{ $committee->id }}">{{ $committee->name }} <small>({{ $committee->members->count() }})</small></h2>
            <p><a class="tg-btn tg-btn-primary tg-btn-sm" href="{{ route('admin.committees.create', ['committee' => $committee->id]) }}">Ajouter un membre</a></p>
            @if ($committee->members->isEmpty())
                <p class="tg-ad-empty">Aucun membre.</p>
            @else
                <ul class="tg-ad-list">
                    @foreach ($committee->members as $m)
                        <li>
                            <div class="tg-ad-item">
                                <h3>{{ trim(($m->title ? $m->title.' ' : '').$m->name) }}</h3>
                                <small>{{ collect([$m->function, $m->institution])->filter()->implode(' · ') }} · ordre {{ $m->position }}</small>
                            </div>
                            <div class="tg-ad-actions">
                                <a class="tg-btn tg-btn-outline tg-btn-sm" href="{{ route('admin.committees.edit', $m) }}" aria-label="Modifier {{ $m->name }}">Modifier</a>
                                <form method="post" action="{{ route('admin.committees.destroy', $m) }}" class="tg-ad-inline" onsubmit="return confirm('Supprimer ce membre ?');">
                                    @csrf
                                    <button type="submit" class="tg-btn tg-btn-danger tg-btn-sm" aria-label="Supprimer {{ $m->name }}">Supprimer</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
@endsection
