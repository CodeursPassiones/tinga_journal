<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * #72 : numéro de numéro saisi par la rédaction (additif, nullable).
 * `issues.number` est un compteur global historique (sans sens éditorial) et reste inchangé.
 * `issues.display_number` : numéro dans le volume, affiché publiquement ; null = déduction habituelle
 * (titre, sinon rang) : l'affichage des numéros existants ne change donc pas.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            if (! Schema::hasColumn('issues', 'display_number')) {
                $table->unsignedSmallInteger('display_number')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de colonne (protection des données).
    }
};
