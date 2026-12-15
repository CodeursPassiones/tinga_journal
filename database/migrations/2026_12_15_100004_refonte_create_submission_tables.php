<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte 0 (#46) : soumissions et circuit éditorial. Une soumission n'est PAS une ligne
 * `articles` (articles.issue_id reste non nul). Pas de cascade depuis `users` : supprimer un
 * compte qui a des soumissions est refusé par la base plutôt que d'effacer des dossiers.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('submissions')) {
            Schema::create('submissions', function (Blueprint $table) {
                $table->id();
                $table->string('matricule')->unique()->nullable(); // TINGA-AAAA-NNNN, attribué à l'envoi
                $table->foreignId('user_id')->constrained(); // auteur correspondant
                $table->foreignId('call_id')->nullable()->constrained('calls')->nullOnDelete();
                $table->foreignId('discipline_id')->nullable()->constrained()->nullOnDelete();
                $table->string('language', 5)->nullable();
                $table->string('title')->nullable();
                $table->string('title_en')->nullable();
                $table->text('abstract')->nullable();
                $table->text('abstract_en')->nullable();
                $table->string('keywords')->nullable();
                $table->json('coauthors')->nullable(); // [{name, institution, email}]
                $table->json('declarations')->nullable();
                $table->timestamp('declarations_at')->nullable();
                $table->string('stage', 20)->default('draft'); // draft puis received, in_review…
                $table->timestamp('stage_changed_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('revision_due_at')->nullable();
                $table->string('decision', 20)->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
                $table->index('stage');
            });
        }

        if (! Schema::hasTable('submission_files')) {
            Schema::create('submission_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
                $table->string('type', 20); // manuscript | revision | letter | report | other
                $table->unsignedInteger('version')->default(1);
                $table->string('path'); // disque `local`, hors public/
                $table->string('original_name');
                $table->unsignedBigInteger('size')->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('submission_events')) {
            Schema::create('submission_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
                $table->string('type', 40);
                $table->text('text')->nullable();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->json('data')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('review_assignments')) {
            Schema::create('review_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
                $table->foreignId('reviewer_id')->constrained('users');
                $table->string('status', 20)->default('invited'); // invited | accepted | declined | pending | reminded | done
                $table->date('due_at')->nullable();
                $table->timestamp('reminded_at')->nullable();
                $table->timestamps();
                $table->unique(['submission_id', 'reviewer_id']);
            });
        }

        if (! Schema::hasTable('reviews')) {
            Schema::create('reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('assignment_id')->constrained('review_assignments')->cascadeOnDelete();
                $table->string('verdict', 30)->nullable();
                $table->unsignedTinyInteger('score')->nullable(); // /20
                $table->json('grid')->nullable(); // relevance, method, contribution, form
                $table->text('comment_author')->nullable();
                $table->text('comment_confidential')->nullable();
                $table->string('file_path')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('submission_messages')) {
            Schema::create('submission_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained();
                $table->text('text');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('notifications')) {
            // Table standard Laravel (Notifiable).
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de table (docs/protection-donnees.md).
    }
};
