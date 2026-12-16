<?php

namespace App\Support;

use App\Models\Article;
use App\Models\ArticleUser;
use App\Models\Issue;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Refonte G (#53) : « Préparer la publication ». Crée, pour une soumission ACCEPTÉE, un article
 * BROUILLON non publié (status DRAFT, state INVALID) dans un numéro choisi. Ne publie rien,
 * ne touche à aucun article existant ; l'édition et la publication relèvent du lot I.
 */
class ArticleDrafter
{
    public function draft(Submission $submission, Issue $issue, User $by): Article
    {
        if ($submission->stage !== Submission::STAGE_ACCEPTED) {
            throw new \DomainException('Seule une soumission acceptée peut être préparée pour la publication.');
        }

        return DB::transaction(function () use ($submission, $issue, $by) {
            // Relecture sous verrou : une seule préparation par soumission.
            $fresh = Submission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            if ($fresh->article_id) {
                throw new \DomainException('Un article est déjà préparé pour cette soumission.');
            }
            $submission->loadMissing('author');

            $article = Article::create([
                'status' => 'DRAFT',
                'state' => 'INVALID',
                'issue_id' => $issue->id,
                'discipline_id' => $submission->discipline_id,
                'user_id' => $submission->user_id,
                'title' => $submission->title,
                'title_en' => $submission->title_en,
                'abstract' => $submission->abstract,
                'en_abstract' => $submission->abstract_en,
                'keywords' => $submission->keywords,
                'language' => $submission->language,
                'received_at' => $submission->submitted_at?->toDateString(),
                'accepted_at' => $submission->decided_at?->toDateString(),
                'submission_id' => $submission->id,
                'order_in_issue' => (int) Article::where('issue_id', $issue->id)->max('order_in_issue') + 1,
            ]);

            $this->attachAuthors($article, $submission);

            $fresh->forceFill(['article_id' => $article->id])->save();
            $submission->forceFill(['article_id' => $article->id]);
            SubmissionWorkflow::log($submission, 'article_prepared', 'Article brouillon préparé dans « '.($issue->title ?: 'numéro '.$issue->id).' ».', $by, ['article_id' => $article->id, 'issue_id' => $issue->id]);

            return $article;
        });
    }

    /** Auteur correspondant, puis co-auteurs (compte existant par courriel, sinon compte « invité » sans mot de passe utilisable). */
    private function attachAuthors(Article $article, Submission $submission): void
    {
        $order = 1;
        $seen = [];
        $link = function (User $user, ?string $affiliation) use ($article, &$order, &$seen) {
            if (isset($seen[$user->id])) {
                return;
            }
            $seen[$user->id] = true;
            ArticleUser::create([
                'article_id' => $article->id,
                'user_id' => $user->id,
                'role' => 'author',
                'order' => $order++,
                'affiliation' => $affiliation ?: $user->institution,
            ]);
        };

        $link($submission->author, $submission->author->institution);

        foreach ((array) $submission->coauthors as $c) {
            $name = trim((string) ($c['name'] ?? ''));
            $email = mb_strtolower(trim((string) ($c['email'] ?? '')));
            if ($name === '' || $email === '') {
                continue;
            }
            $user = User::whereRaw('lower(email) = ?', [$email])->first();
            if (! $user) {
                $parts = preg_split('/\s+/', $name);
                $last = count($parts) > 1 ? array_pop($parts) : $name;
                $user = User::create([
                    'firstname' => implode(' ', $parts) ?: $last,
                    'lastname' => $last,
                    'email' => $email,
                    'institution' => $c['institution'] ?? null,
                    // Mot de passe aléatoire inutilisable : compte « invité », sans rôle ni courriel envoyé.
                    'password' => bin2hex(random_bytes(24)),
                    'status' => User::STATUS_INVITED,
                ]);
            }
            $link($user, $c['institution'] ?? null);
        }
    }
}
