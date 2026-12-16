<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte H (#54) : préférences de notification par catégorie (additif, nullable).
 * `users.notification_preferences` : JSON {catégorie: "email"|"app"}. Absent = e-mail pour tout.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'notification_preferences')) {
                $table->json('notification_preferences')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de colonne (protection des données).
    }
};
