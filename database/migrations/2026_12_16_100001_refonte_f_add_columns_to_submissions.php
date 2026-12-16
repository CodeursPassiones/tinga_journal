<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte F (#52) : deux colonnes manquantes pour l'assistant de soumission (additif, nullable).
 * `keywords_en` : mots-clés anglais ; `article_type` : type d'article (voir Submission::ARTICLE_TYPES).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('submissions', 'keywords_en')) {
                $table->string('keywords_en')->nullable()->after('keywords');
            }
            if (! Schema::hasColumn('submissions', 'article_type')) {
                $table->string('article_type', 30)->nullable()->after('language');
            }
        });
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de colonne (protection des données).
    }
};
