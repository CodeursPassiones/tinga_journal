<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte G (#53) : deux fils de messages distincts par soumission.
 * `thread` : 'author' (auteur <-> rédaction, défaut : les lignes existantes y restent) ou
 * 'reviewer' (rédaction <-> un évaluateur, jamais visible de l'auteur) ; `assignment_id` :
 * l'assignation concernée pour le fil évaluateur. Additif, défaut / nullable.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('submission_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('submission_messages', 'thread')) {
                $table->string('thread', 10)->default('author')->after('submission_id');
            }
            if (! Schema::hasColumn('submission_messages', 'assignment_id')) {
                $table->foreignId('assignment_id')->nullable()->after('thread')
                    ->constrained('review_assignments')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de colonne (protection des données).
    }
};
