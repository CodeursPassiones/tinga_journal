<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recette #74 : tours d'évaluation. `review_assignments.round` (entier non signé, défaut 1) :
 * les assignations existantes restent au tour 1, aucune donnée n'est modifiée ni supprimée.
 * L'unicité (soumission, évaluateur) devient (soumission, évaluateur, tour) : un même évaluateur
 * peut être réinvité à un tour suivant, jamais deux fois dans le même tour. Seul un index d'unicité
 * est remplacé par un index plus large (aucune donnée en cause, toute paire existante reste valide).
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('review_assignments', 'round')) {
            Schema::table('review_assignments', function (Blueprint $table) {
                $table->unsignedInteger('round')->default(1);
            });
        }

        Schema::table('review_assignments', function (Blueprint $table) {
            $table->unique(['submission_id', 'reviewer_id', 'round'], 'review_assignments_submission_reviewer_round_unique');
        });
        Schema::table('review_assignments', function (Blueprint $table) {
            $table->dropUnique(['submission_id', 'reviewer_id']);
        });
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de colonne ni d'index (protection des données).
    }
};
