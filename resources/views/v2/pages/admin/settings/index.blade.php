@extends('v2.pages.admin.base')
@section('title', 'Paramètres de la revue - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/revue.css') }}">
@endsection
@section('admin-content')
    <h1>Paramètres de la revue</h1>
    <p class="tg-ad-lead">Les textes longs acceptent le Markdown (titres <code>##</code>, <code>**gras**</code>, listes, liens). Le HTML brut est ignoré.</p>
    @include('v2.pages.admin.partials.flash')
    <form class="tg-ad-form" method="post" action="{{ route('admin.settings.update') }}" novalidate>
        @csrf
        @foreach ($fields as $key => [$label, $type])
            @php($name = str_replace('.', '_', $key))
            @if ($type === 'markdown' || $type === 'lines')
                <x-tg.field :name="$name" as="textarea" :label="$label" :value="$values[$key]" :rows="$type === 'lines' ? 3 : 8"
                    :help="in_array($key, ['journal.terms', 'journal.privacy']) ? 'Texte par défaut à faire valider par la revue avant publication.' : null" />
            @else
                <x-tg.field :name="$name" :type="$type" :label="$label" :value="$values[$key]" />
            @endif
        @endforeach
        <button type="submit" class="tg-btn tg-btn-primary">Enregistrer</button>
    </form>
@endsection
