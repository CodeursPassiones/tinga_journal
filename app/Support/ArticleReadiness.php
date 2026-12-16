<?php

namespace App\Support;

use App\Models\Article;

/**
 * Refonte I (#55) : un article est « prêt » à être publié avec son numéro s'il a un titre,
 * un résumé et au moins un auteur. Le PDF est recommandé mais n'est pas bloquant.
 */
class ArticleReadiness
{
    /** Statuts qu'une publication de numéro peut faire passer à PUBLISHED. */
    public const PUBLISHABLE_STATUSES = ['DRAFT', 'SUBMITTED', 'IN_REVIEW', 'INCOMING'];

    /** @return array<int, string> éléments manquants (vide = prêt) */
    public static function missing(Article $article): array
    {
        $missing = [];
        if (blank($article->title)) {
            $missing[] = 'titre';
        }
        if (blank($article->abstract)) {
            $missing[] = 'résumé';
        }
        if (! $article->articleUsers()->where('role', 'author')->exists()) {
            $missing[] = 'auteur';
        }

        return $missing;
    }

    public static function isReady(Article $article): bool
    {
        return self::missing($article) === [];
    }

    public static function hasPdf(Article $article): bool
    {
        return $article->files()->where('mime_type', 'like', '%pdf%')->exists();
    }

    /** Recalcule `state` d'un article non publié (un article publié reste VALID). */
    public static function syncState(Article $article): void
    {
        if ($article->status === 'PUBLISHED') {
            return;
        }
        $state = self::isReady($article) ? 'VALID' : 'INVALID';
        if ($article->state !== $state) {
            $article->update(['state' => $state]);
        }
    }
}
