@extends('v2.pages.admin.base')
@section('title', 'Numéros - Administration')
@section('style')
    <link rel="stylesheet" href="{{ asset('assets/css/v2/editor.css') }}">
@endsection
@section('admin-content')
    <h1>Numéros</h1>
    @include('v2.pages.admin.editor._nav')
    <div class="tg-ad-toolbar">
        <p class="tg-ad-lead">Créez un numéro, ordonnez son sommaire, prévisualisez-le puis publiez-le.</p>
        <a class="tg-btn tg-btn-primary" href="{{ route('admin.issues-v2.create') }}">Créer un numéro</a>
    </div>
    @if ($issues->isEmpty())
        <p class="tg-ad-empty">Aucun numéro.</p>
    @else
        <div class="tg-ad-tablewrap">
        <table class="tg-ed-table">
            <thead><tr><th scope="col">Numéro</th><th scope="col">Volume</th><th scope="col">Type</th><th scope="col">Articles</th><th scope="col">Statut</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            @foreach ($issues as $issue)
                <tr>
                    <td>{{ $issue->title }}</td>
                    <td>{{ $issue->volume?->title }}</td>
                    <td>{{ $issue->typeLabel() }}</td>
                    <td>{{ $issue->articles_count }}</td>
                    <td><span class="tg-ed-badge {{ $issue->status === 'published' ? 'is-ok' : '' }}">{{ $issue->status === 'published' ? 'Publié' : 'Brouillon' }}</span></td>
                    <td><a href="{{ route('admin.issues-v2.edit', $issue) }}">Modifier</a> · <a href="{{ route('admin.issues-v2.preview', $issue) }}">Aperçu</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
</div>
        {{ $issues->links() }}
    @endif
@endsection
