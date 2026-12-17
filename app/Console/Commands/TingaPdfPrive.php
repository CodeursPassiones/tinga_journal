<?php

namespace App\Console\Commands;

use App\Models\File;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Copie les PDF d'articles publics vers le disque privé (#43). Ne supprime et ne déplace RIEN :
 * les fichiers publics d'origine restent en place (retour arrière possible). Idempotente.
 */
class TingaPdfPrive extends Command
{
    protected $signature = 'tinga:pdf-prive {--dry-run : Ne copie rien et n\'écrit rien en base}';

    protected $description = 'Copie les PDF publics des articles vers storage/app/articles/pdf (aucune suppression)';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $disk = Storage::disk('local');
        $copies = 0;
        $dejaFaits = 0;
        $manquants = [];
        $erreurs = [];

        foreach (File::orderBy('id')->cursor() as $file) {
            if ($file->private_path) {
                $dejaFaits++;

                continue;
            }
            $source = $file->legacyPublicFullPath();
            if (! $source) {
                $manquants[] = "#{$file->id} {$file->path}";

                continue;
            }

            $cible = File::PRIVATE_DIR.'/'.basename($source);
            $hash = hash_file('sha256', $source);

            if ($disk->exists($cible)) {
                // Ne jamais écraser un fichier existant différent.
                if (hash_file('sha256', $disk->path($cible)) !== $hash) {
                    $erreurs[] = "#{$file->id} : {$cible} existe déjà avec un contenu différent (non écrasé)";

                    continue;
                }
            } elseif (! $dry) {
                $disk->makeDirectory(File::PRIVATE_DIR);
                $flux = fopen($source, 'rb');
                $ok = $flux && $disk->put($cible, $flux);
                if (is_resource($flux)) {
                    fclose($flux);
                }
                if (! $ok || ! $disk->exists($cible) || hash_file('sha256', $disk->path($cible)) !== $hash) {
                    $erreurs[] = "#{$file->id} : copie ou vérification sha256 échouée pour {$cible}";

                    continue;
                }
            }

            if (! $dry) {
                $file->forceFill(['private_path' => $cible])->save();
            }
            $copies++;
        }

        $this->info(($dry ? '[dry-run] ' : '')."Copiés : $copies");
        $this->info("Déjà faits : $dejaFaits");
        $this->line('Fichiers publics manquants : '.count($manquants));
        foreach ($manquants as $m) {
            $this->line("  - $m");
        }
        foreach ($erreurs as $e) {
            $this->error($e);
        }
        $this->line('Erreurs : '.count($erreurs));

        return $erreurs ? self::FAILURE : self::SUCCESS;
    }
}
