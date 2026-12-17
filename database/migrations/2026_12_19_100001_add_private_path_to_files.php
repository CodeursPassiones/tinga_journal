<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration ADDITIVE (#43) : chemin du PDF sur le disque privé « local » (storage/app).
 * Les colonnes `path` et `url` (emplacement public d'origine) ne sont pas touchées.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('files', 'private_path')) {
            Schema::table('files', function (Blueprint $table) {
                $table->string('private_path')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : aucune suppression de colonne (règle du dépôt).
    }
};
