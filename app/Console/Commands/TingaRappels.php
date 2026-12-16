<?php

namespace App\Console\Commands;

use App\Support\Reminders;
use Illuminate\Console\Command;

/** Refonte H (#54) : rappels d'échéances. Idempotent ; planifiée chaque jour (app/Console/Kernel.php). */
class TingaRappels extends Command
{
    protected $signature = 'tinga:rappels {--dry-run : liste les rappels sans rien créer ni envoyer}';

    protected $description = 'Envoie les rappels d\'échéance (évaluations J-7/J-1/retard, révisions, dossiers en retard)';

    public function handle(Reminders $reminders): int
    {
        $dry = (bool) $this->option('dry-run');
        $log = $reminders->run($dry);

        foreach ($log as $row) {
            $this->line(($dry ? '[simulation] ' : '').$row['kind'].' -> '.$row['to'].' : '.$row['text']);
        }
        $this->info(count($log).' rappel(s) '.($dry ? 'à envoyer (simulation, rien n\'a été envoyé).' : 'envoyé(s).'));

        return self::SUCCESS;
    }
}
