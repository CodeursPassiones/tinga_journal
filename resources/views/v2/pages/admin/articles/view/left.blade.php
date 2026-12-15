<nav aria-label="Étapes de l'article">
    <ul class="tg-ad-tabs">
        <li><a href="{{ route('admin.articles.view.metadata', $article->matricule) }}"
                aria-current="{{ Str::startsWith(request()->path(), 'admin/articles/view/metadata') ? 'page' : 'false' }}">Métadonnées</a></li>
        <li><a href="{{ route('admin.articles.view.files', $article->matricule) }}"
                aria-current="{{ Str::startsWith(request()->path(), 'admin/articles/view/files') ? 'page' : 'false' }}">Fichiers</a></li>
        <li><a href="{{ route('admin.articles.view.authors', $article->matricule) }}"
                aria-current="{{ Str::startsWith(request()->path(), 'admin/articles/view/authors') ? 'page' : 'false' }}">Auteur(s)</a></li>
    </ul>
</nav>
