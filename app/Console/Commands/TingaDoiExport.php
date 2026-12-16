<?php

namespace App\Console\Commands;

use App\Models\Issue;
use App\Services\DoiGenerator;
use App\Support\ArticleCitation;
use App\Support\IssueLabel;
use Illuminate\Console\Command;

class TingaDoiExport extends Command
{
    protected $signature = 'tinga:doi-export {--issue= : ID du numéro} {--output= : Fichier CSV (sinon sortie standard)}';

    protected $description = 'CSV des métadonnées du numéro et de ses articles publiés, pour dépôt manuel (DataCite / Zenodo)';

    private const COLS = ['doi', 'resourceType', 'title', 'title_en', 'creators', 'orcids', 'publisher', 'publicationYear', 'language', 'url', 'abstract', 'keywords', 'journal', 'issn', 'volume', 'issue', 'pages', 'isPartOf'];

    /** Neutralise l'injection de formule dans un tableur. */
    private function cell($v): string
    {
        $v = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $v))));

        return preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;
    }

    public function handle(DoiGenerator $gen): int
    {
        $issue = Issue::with('volume')->find((int) $this->option('issue'));
        if (! $issue) {
            $this->error('Numéro introuvable : indiquez --issue=ID.');

            return self::FAILURE;
        }
        $out = fopen($this->option('output') ?: 'php://output', 'w');
        fputcsv($out, self::COLS);
        $publisher = (string) tinga_setting('journal.publisher');
        $journal = (string) tinga_setting('journal.name');
        $issn = (string) tinga_setting('journal.issn');
        $vol = $issue->volume ? IssueLabel::volumeNumber($issue->volume) : '';
        $num = IssueLabel::issueNumber($issue);

        fputcsv($out, array_map(fn ($v) => $v, [
            $issue->doi, 'Issue', $this->cell($issue->title), '', $this->cell($issue->director), '', $this->cell($publisher),
            IssueLabel::year($issue), 'fr', route('v2.issues.show', $issue->id), $this->cell($issue->description), '',
            $this->cell($journal), $issn, $vol, $num, '', '',
        ]));
        $missing = blank($issue->doi) ? 1 : 0;
        foreach ($gen->orderedArticles($issue) as $a) {
            $a->load('issue.volume', 'articleUsers.user');
            $authors = ArticleCitation::authors($a);
            $missing += blank($a->doi) ? 1 : 0;
            fputcsv($out, [
                $a->doi, 'JournalArticle', $this->cell($a->title), $this->cell($a->title_en),
                $this->cell($authors->map(fn ($x) => $x['last'].', '.$x['first'])->implode('; ')),
                $authors->pluck('orcid')->filter()->implode('; '), $this->cell($publisher),
                ArticleCitation::year($a), $a->language ?: 'fr', route('web.articles.show', $a->id),
                $this->cell($a->abstract), $this->cell($a->keywords), $this->cell($journal), $issn, $vol, $num,
                $this->cell($a->pages), $issue->doi,
            ]);
        }
        if ($this->option('output')) {
            fclose($out);
        }
        if ($missing) {
            $this->getOutput()->getErrorStyle()->warning("$missing ligne(s) sans DOI : lancez d'abord tinga:doi --issue={$issue->id}.");
        }

        return self::SUCCESS;
    }
}
