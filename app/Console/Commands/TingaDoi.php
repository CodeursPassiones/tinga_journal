<?php

namespace App\Console\Commands;

use App\Models\Issue;
use App\Services\DoiGenerator;
use Illuminate\Console\Command;

class TingaDoi extends Command
{
    protected $signature = 'tinga:doi {--issue= : ID du numéro} {--dry-run : Affiche sans écrire}';

    protected $description = 'Attribue les DOI manquants au numéro et à ses articles publiés (sans jamais écraser un DOI existant)';

    public function handle(DoiGenerator $doi): int
    {
        $issue = Issue::find((int) $this->option('issue'));
        if (! $issue) {
            $this->error('Numéro introuvable : indiquez --issue=ID.');

            return self::FAILURE;
        }
        if (! $doi->enabled()) {
            $this->warn('Aucun préfixe DOI configuré (TINGA_DOI_PREFIX) : rien à faire.');

            return self::FAILURE;
        }
        $dry = (bool) $this->option('dry-run');
        $rows = $doi->assign($issue, $dry);
        $this->table(['Type', 'ID', 'Titre', 'DOI', 'Statut'], array_map(fn ($r) => [$r['type'], $r['id'], mb_substr($r['label'], 0, 50), $r['doi'], $r['status']], $rows));
        $n = count(array_filter($rows, fn ($r) => $r['status'] === 'assigned'));
        $this->info($dry ? "Simulation : $n DOI seraient attribués." : "$n DOI attribués.");

        return self::SUCCESS;
    }
}
