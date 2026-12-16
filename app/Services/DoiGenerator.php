<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Issue;
use App\Support\IssueLabel;

/**
 * Génération des DOI (cahier des charges §2) :
 *  - article : {prefix}.{année}.v{vol}.n{num}.{ordre sur 2 chiffres}
 *  - numéro  : {prefix}.v{vol}.n{num}
 * Préfixe vide (TINGA_DOI_PREFIX) => rien n'est généré. Un DOI existant n'est jamais écrasé.
 */
class DoiGenerator
{
    public function prefix(): string
    {
        return rtrim(trim((string) config('tinga.doi_prefix')), '. ');
    }

    public function enabled(): bool
    {
        return $this->prefix() !== '';
    }

    public function issueDoi(Issue $issue): ?string
    {
        if (! $this->enabled()) {
            return null;
        }
        $issue->loadMissing('volume');

        return $this->prefix().'.v'.($issue->volume ? IssueLabel::volumeNumber($issue->volume) : 0).'.n'.IssueLabel::issueNumber($issue);
    }

    /** $order : rang dans le numéro, utilisé si `order_in_issue` est vide. */
    public function articleDoi(Article $article, ?int $order = null): ?string
    {
        if (! $this->enabled()) {
            return null;
        }
        $issue = $article->issue()->with('volume')->first();
        if (! $issue) {
            return null;
        }
        $n = $article->order_in_issue ?: ($order ?: 1);
        $year = IssueLabel::year($issue) ?? (string) ($issue->volume->year ?? '');

        return $this->prefix().'.'.$year.'.v'.($issue->volume ? IssueLabel::volumeNumber($issue->volume) : 0)
            .'.n'.IssueLabel::issueNumber($issue).'.'.sprintf('%02d', $n);
    }

    /** Articles publiés d'un numéro, dans l'ordre du sommaire. */
    public function orderedArticles(Issue $issue)
    {
        return Article::published()->where('issue_id', $issue->id)->get()
            ->sortBy(fn ($a) => [$a->order_in_issue ?: PHP_INT_MAX, mb_strtolower((string) $a->title), $a->id])
            ->values();
    }

    /**
     * Attribue les DOI manquants (numéro + articles publiés). Sans effet si le préfixe est vide.
     *
     * @return array<int, array{type:string,id:int,label:string,doi:?string,status:string}> statut : assigned | kept | conflict
     */
    public function assign(Issue $issue, bool $dryRun = false): array
    {
        if (! $this->enabled()) {
            return [];
        }
        $rows = [];
        $rows[] = $this->assignOne('issue', $issue, $this->issueDoi($issue), (string) $issue->title, $dryRun);
        foreach ($this->orderedArticles($issue) as $i => $article) {
            $rows[] = $this->assignOne('article', $article, $this->articleDoi($article, $i + 1), (string) $article->title, $dryRun);
        }

        return $rows;
    }

    private function assignOne(string $type, $model, ?string $doi, string $label, bool $dryRun): array
    {
        $row = ['type' => $type, 'id' => $model->id, 'label' => $label, 'doi' => $model->doi, 'status' => 'kept'];
        if (filled($model->doi)) {
            return $row;
        }
        $row['doi'] = $doi;
        $taken = Issue::where('doi', $doi)->exists() || Article::where('doi', $doi)->exists();
        if ($taken) {
            $row['status'] = 'conflict';

            return $row;
        }
        if (! $dryRun) {
            // Mise à jour conditionnelle : un DOI saisi entre-temps n'est jamais écrasé.
            $n = $model::query()->whereKey($model->id)
                ->where(fn ($q) => $q->whereNull('doi')->orWhere('doi', ''))
                ->update(['doi' => $doi]);
            if (! $n) {
                $row['status'] = 'kept';

                return $row;
            }
        }
        $row['status'] = 'assigned';

        return $row;
    }
}
