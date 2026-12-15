<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte 0 (#46) : colonnes de compte. Additif seulement.
 * `orcid` et `bio` existent déjà (bio reste en varchar(255) : pas de change()).
 */
return new class extends Migration {
    public function up(): void
    {
        $add = fn (string $col) => ! Schema::hasColumn('users', $col);

        Schema::table('users', function (Blueprint $table) use ($add) {
            if ($add('institution')) {
                $table->string('institution')->nullable();
            }
            if ($add('status')) {
                $table->string('status', 20)->default('active'); // active | invited
            }
            if ($add('invited_at')) {
                $table->timestamp('invited_at')->nullable();
            }
            if ($add('accepted_terms_at')) {
                $table->timestamp('accepted_terms_at')->nullable();
            }
            if ($add('locale')) {
                $table->string('locale', 5)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de colonne (docs/protection-donnees.md).
    }
};
