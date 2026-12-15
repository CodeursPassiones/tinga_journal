@extends('v2.pages.admin.base')
@section('title', 'Article - Administration')
@section('admin-content')
    <h1>{{ $article->wasRecentlyCreated ? 'Créer' : 'Modifier' }} un article dans le numéro {{ $issue->title }} (@formatDateOnly($issue->publication_date))</h1>
    <p class="tg-ad-lead">Renseignez les métadonnées, les fichiers et les auteurs, puis soumettez l'article.</p>

    @include('v2.pages.admin.articles.view.left')

    <div class="tg-ad-cols">
        <div>
            @yield('article-form')
        </div>
        @include('v2.pages.admin.articles.view.right')
    </div>
@endsection
@push('js')
    <script src="{{ asset('app-js/admin/article/submit.js') }}"></script>
@endpush
