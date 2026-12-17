<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Inventaire en LECTURE SEULE : nombre de lignes par table et de fichiers publics.
 * À lancer avant et après chaque déploiement (docs/protection-donnees.md).
 */
class TingaInventaire extends Command
{
    protected $signature = 'tinga:inventaire
        {--save= : Enregistre l\'inventaire dans ce fichier JSON}
        {--compare= : Compare avec un inventaire JSON ; code de sortie 1 si un nombre a baissé}';

    protected $description = 'Compte les lignes des tables clés et les fichiers de storage/app/public (lecture seule)';

    private const TABLES = ['articles', 'files', 'users', 'volumes', 'issues', 'disciplines', 'article_users', 'roles'];

    /**
     * Tables de la refonte (design v2) : comptées seulement si elles existent,
     * pour que l'inventaire tourne avant comme après leur migration.
     */
    private const TABLES_REFONTE = [
        'submissions', 'submission_files', 'submission_events', 'submission_messages',
        'review_assignments', 'reviews', 'notifications', 'news', 'events',
        'event_speakers', 'event_attachments', 'calls', 'documents', 'committees',
        'committee_members', 'contact_messages', 'journal_settings',
    ];

    public function handle(): int
    {
        $current = $this->inventaire();

        $this->table(['Élément', 'Nombre'], collect($current)->map(fn ($n, $k) => [$k, $n])->values()->all());

        if ($path = $this->option('save')) {
            file_put_contents($path, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)."\n");
            $this->info("Inventaire enregistré dans $path");
        }

        if ($path = $this->option('compare')) {
            return $this->compare($current, $path);
        }

        return self::SUCCESS;
    }

    private function inventaire(): array
    {
        $result = [];
        foreach (self::TABLES as $table) {
            $result[$table] = DB::table($table)->count();
        }
        foreach (self::TABLES_REFONTE as $table) {
            if (Schema::hasTable($table)) {
                $result[$table] = DB::table($table)->count();
            }
        }
        $result['fichiers_storage_public'] = $this->compterFichiers(config('filesystems.disks.public.root'));
        // Manuscrits et rapports déposés (disque privé) : seule copie, hors de storage/app/public.
        $result['fichiers_soumissions'] = $this->compterFichiers(config('filesystems.disks.local.root').'/submissions');
        // PDF d'articles sur le disque privé (#43).
        $result['fichiers_pdf_prives'] = $this->compterFichiers(\Illuminate\Support\Facades\Storage::disk('local')->path('articles/pdf'));

        return $result;
    }

    private function compterFichiers(?string $dir): int
    {
        if (! $dir || ! is_dir($dir)) {
            return 0;
        }
        $count = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getFilename() !== '.gitignore') {
                $count++;
            }
        }

        return $count;
    }

    private function compare(array $current, string $path): int
    {
        if (! is_file($path)) {
            $this->error("Fichier introuvable : $path");

            return self::FAILURE;
        }
        $before = json_decode(file_get_contents($path), true);
        if (! is_array($before)) {
            $this->error("JSON invalide : $path");

            return self::FAILURE;
        }

        $rows = [];
        $baisse = false;
        foreach ($before as $key => $old) {
            $new = $current[$key] ?? 0;
            $diff = $new - $old;
            if ($diff < 0) {
                $baisse = true;
            }
            $rows[] = [$key, $old, $new, ($diff > 0 ? '+' : '').$diff, $diff < 0 ? 'BAISSE' : ''];
        }
        // Éléments apparus depuis l'inventaire de référence (ex. tables créées par le déploiement).
        foreach (array_diff_key($current, $before) as $key => $new) {
            $rows[] = [$key, '—', $new, '+'.$new, 'NOUVEAU'];
        }
        $this->table(['Élément', 'Avant', 'Après', 'Écart', ''], $rows);

        if ($baisse) {
            $this->error('ALERTE : au moins un nombre a baissé. Restaurer depuis la sauvegarde si ce n\'est pas voulu.');

            return self::FAILURE;
        }
        $this->info('Aucune baisse constatée.');

        return self::SUCCESS;
    }
}
