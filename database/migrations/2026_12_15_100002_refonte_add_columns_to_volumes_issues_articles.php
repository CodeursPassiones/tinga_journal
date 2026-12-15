<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte 0 (#46) : colonnes additives sur volumes, issues, articles, article_users.
 * `articles.issue_id` reste non nul ; aucune modification de l'enum status/state.
 * `articles.submission_id` est un simple entier indexé (pas de clé étrangère : on ne
 * lie pas une table existante à une table nouvelle ; la cohérence est portée par l'application).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('volumes', function (Blueprint $table) {
            if (! Schema::hasColumn('volumes', 'cover_path')) {
                $table->string('cover_path')->nullable();
            }
        });

        Schema::table('issues', function (Blueprint $table) {
            if (! Schema::hasColumn('issues', 'type')) {
                $table->string('type', 30)->default('periodical'); // periodical | special | proceedings | collective
            }
            if (! Schema::hasColumn('issues', 'director')) {
                $table->string('director')->nullable();
            }
            if (! Schema::hasColumn('issues', 'cover_path')) {
                $table->string('cover_path')->nullable();
            }
            if (! Schema::hasColumn('issues', 'full_pdf_path')) {
                $table->string('full_pdf_path')->nullable();
            }
            if (! Schema::hasColumn('issues', 'full_pdf_size')) {
                $table->unsignedBigInteger('full_pdf_size')->nullable();
            }
            if (! Schema::hasColumn('issues', 'doi')) {
                $table->string('doi')->nullable()->unique();
            }
            if (! Schema::hasColumn('issues', 'status')) {
                $table->string('status', 20)->default('published'); // l'existant reste publié
            }
            if (! Schema::hasColumn('issues', 'published_label')) {
                $table->string('published_label')->nullable(); // ex. « Décembre 2025 »
            }
            // `description` existe déjà.
        });

        Schema::table('articles', function (Blueprint $table) {
            $cols = [
                'title_en' => fn () => $table->string('title_en')->nullable(),
                'language' => fn () => $table->string('language', 5)->nullable(),
                'pages' => fn () => $table->string('pages', 30)->nullable(),
                'received_at' => fn () => $table->date('received_at')->nullable(),
                'accepted_at' => fn () => $table->date('accepted_at')->nullable(),
                'submission_id' => fn () => $table->unsignedBigInteger('submission_id')->nullable()->index(),
                'order_in_issue' => fn () => $table->unsignedInteger('order_in_issue')->nullable(),
                'doi_registered_at' => fn () => $table->timestamp('doi_registered_at')->nullable(),
                'body' => fn () => $table->text('body')->nullable(),
            ];
            foreach ($cols as $name => $define) {
                if (! Schema::hasColumn('articles', $name)) {
                    $define();
                }
            }
        });

        Schema::table('article_users', function (Blueprint $table) {
            if (! Schema::hasColumn('article_users', 'order')) {
                $table->unsignedInteger('order')->default(0);
            }
            if (! Schema::hasColumn('article_users', 'affiliation')) {
                $table->string('affiliation')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de colonne (docs/protection-donnees.md).
    }
};
