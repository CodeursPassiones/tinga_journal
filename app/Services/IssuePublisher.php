<?php

namespace App\Services;

use App\Exceptions\InvalidStageTransition;
use App\Models\Article;
use App\Models\Issue;
use App\Models\Submission;
use App\Models\User;
use App\Support\ArticleReadiness;
use App\Support\Notifier;
use App\Support\SubmissionWorkflow;
use Illuminate\Support\Facades\DB;

/**
 * Refonte I (#55) : publication et dépublication d'un numéro.
 *
 * Publication (une seule transaction) : numéro `published`, articles prêts PUBLISHED/VALID,
 * DOI manquants (jamais d'écrasement), soumissions liées -> étape `published` (événement
 * visible de l'auteur). Les auteurs sont notifiés après validation de la transaction.
 * Dépublication : le numéro repasse en brouillon et ses articles publiés sont masqués
 * (statut DRAFT) ; aucune donnée n'est supprimée (DOI, dates, fichiers conservés).
 */
class IssuePublisher
{
    public function __construct(private DoiGenerator $dois, private SubmissionWorkflow $workflow)
    {
    }

    /** @return array{published:int,skipped:array<int,string>,doi:array,submissions:int} */
    public function publish(Issue $issue, User $by): array
    {
        $newlyPublished = [];
        $skipped = [];
        $doi = [];
        $submissions = 0;

        DB::transaction(function () use ($issue, $by, &$newlyPublished, &$skipped, &$doi, &$submissions) {
            $locked = Issue::whereKey($issue->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === Issue::STATUS_PUBLISHED) {
                throw new \DomainException('Ce numéro est déjà publié.');
            }

            $articles = Article::where('issue_id', $locked->id)->get();
            foreach ($articles as $article) {
                if ($article->isPublished()) {
                    continue;
                }
                if (! in_array($article->status, ArticleReadiness::PUBLISHABLE_STATUSES, true)) {
                    continue; // archivé, refusé : jamais publié automatiquement
                }
                $missing = ArticleReadiness::missing($article);
                if ($missing) {
                    $skipped[] = ($article->title ?: 'Article n° '.$article->id).' (manque : '.implode(', ', $missing).')';

                    continue;
                }
                $article->forceFill([
                    'status' => 'PUBLISHED',
                    'state' => 'VALID',
                    'publication_date' => $article->publication_date ?: now(),
                ])->save();
                $newlyPublished[] = $article;
            }

            $publishedCount = Article::published()->where('issue_id', $locked->id)->count();
            if ($publishedCount === 0) {
                throw new \DomainException('Aucun article prêt à publier dans ce numéro (titre, résumé et auteur requis).');
            }

            $locked->forceFill(['status' => Issue::STATUS_PUBLISHED])->save();
            $doi = $this->dois->assign($locked->fresh());

            // Soumissions liées : accepted -> published (journalisé, visible de l'auteur).
            $label = $locked->title ?: 'numéro '.$locked->id;
            foreach (Article::published()->where('issue_id', $locked->id)->whereNotNull('submission_id')->get() as $article) {
                $submission = Submission::find($article->submission_id);
                if (! $submission || $submission->stage !== Submission::STAGE_ACCEPTED) {
                    continue;
                }
                try {
                    $this->workflow->transition(
                        $submission, Submission::STAGE_PUBLISHED, $by,
                        'Votre article est publié dans « '.$label.' ».',
                        'stage_changed', [], ['article_id' => $article->id, 'issue_id' => $locked->id]
                    );
                    $submissions++;
                } catch (InvalidStageTransition $e) {
                    // étape modifiée entre-temps : on laisse la soumission telle quelle
                }
            }

            $issue->setRawAttributes($locked->fresh()->getAttributes(), true);
        });

        $this->notifyAuthors($issue, $newlyPublished);

        return ['published' => count($newlyPublished), 'skipped' => $skipped, 'doi' => $doi, 'submissions' => $submissions];
    }

    public function unpublish(Issue $issue): int
    {
        return DB::transaction(function () use ($issue) {
            $locked = Issue::whereKey($issue->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Issue::STATUS_PUBLISHED) {
                throw new \DomainException('Ce numéro n\'est pas publié.');
            }
            // Protection des données : une republication ne republie que les articles « prêts ».
            // Si un article publié de ce numéro ne l'est pas (ancien article sans résumé ou sans auteur),
            // la dépublication le ferait disparaître du site sans retour automatique : on refuse.
            $incomplete = Article::where('issue_id', $locked->id)->where('status', 'PUBLISHED')->get()
                ->reject(fn (Article $a) => ArticleReadiness::isReady($a));
            if ($incomplete->isNotEmpty()) {
                throw new \DomainException('Dépublication impossible : ces articles publiés sont incomplets et ne seraient pas republiés automatiquement. Complétez-les d\'abord : '
                    .$incomplete->map(fn (Article $a) => '« '.($a->title ?: 'sans titre').' » ('.implode(', ', ArticleReadiness::missing($a)).')')->implode(' ; ').'.');
            }
            $locked->forceFill(['status' => Issue::STATUS_DRAFT])->save();
            $hidden = Article::where('issue_id', $locked->id)->where('status', 'PUBLISHED')->update(['status' => 'DRAFT']);
            $issue->setRawAttributes($locked->fresh()->getAttributes(), true);

            return $hidden;
        });
    }

    /** @param array<int, Article> $articles */
    private function notifyAuthors(Issue $issue, array $articles): void
    {
        $url = route('v2.issues.show', $issue->id, false);
        $label = $issue->title ?: 'Numéro '.$issue->id;
        foreach ($articles as $article) {
            $users = $article->articleUsers()->with('user')->get()->pluck('user')->filter()->unique('id');
            foreach ($users as $user) {
                Notifier::send(
                    $user, 'suivi', 'issue_published',
                    fn () => __('Numéro publié : :label', ['label' => $label]),
                    fn () => __('Votre article « :title » est publié dans le numéro « :label » de la revue Tɩ́ɩ́ŋá.', ['title' => $article->title, 'label' => $label]),
                    $url, null, filled($user->email), 'issue:'.$issue->id.':article:'.$article->id
                );
            }
        }
    }
}
