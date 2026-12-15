<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refonte 0 (#46) : contenus éditoriaux (appels, actualités, événements, contact,
 * comités, documents, paramètres). Nouvelles tables seulement.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('calls')) {
            Schema::create('calls', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('summary')->nullable();
                $table->longText('body')->nullable();
                $table->string('theme')->nullable();
                $table->date('deadline')->nullable();
                $table->foreignId('issue_id')->nullable()->constrained()->nullOnDelete();
                $table->string('pdf_path')->nullable();
                $table->string('status', 20)->default('draft'); // draft | published | closed
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'deadline']);
            });
        }

        if (! Schema::hasTable('news')) {
            Schema::create('news', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('category', 30)->default('institutional'); // release | call | institutional | event
                $table->text('excerpt')->nullable();
                $table->longText('body')->nullable();
                $table->string('image_path')->nullable();
                $table->string('image_credit')->nullable();
                $table->string('status', 20)->default('draft'); // draft | published
                $table->timestamp('published_at')->nullable();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('issue_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('call_id')->nullable()->constrained('calls')->nullOnDelete();
                $table->timestamps();
                $table->index(['status', 'published_at']);
            });
        }

        if (! Schema::hasTable('events')) {
            Schema::create('events', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('type', 50)->nullable();
                $table->longText('description')->nullable();
                $table->text('publication_note')->nullable();
                $table->string('image_path')->nullable();
                $table->string('image_credit')->nullable();
                $table->dateTime('starts_at')->nullable();
                $table->dateTime('ends_at')->nullable();
                $table->string('schedule')->nullable(); // horaires
                $table->string('location')->nullable();
                $table->string('entry')->nullable();
                $table->string('contact')->nullable(); // défaut : courriel de la revue
                $table->string('registration_url')->nullable();
                $table->string('status', 20)->default('draft'); // draft | published
                $table->timestamps();
                $table->index(['status', 'starts_at']);
            });
        }

        if (! Schema::hasTable('event_speakers')) {
            Schema::create('event_speakers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('institution')->nullable();
                $table->string('role')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('event_attachments')) {
            Schema::create('event_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('event_id')->constrained()->cascadeOnDelete();
                $table->string('label');
                $table->string('path');
                $table->unsignedBigInteger('size')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email');
                $table->string('subject');
                $table->text('message');
                $table->string('ip_hash', 64)->nullable(); // IP hachée, jamais en clair
                $table->timestamp('read_at')->nullable();
                $table->timestamp('handled_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('committees')) {
            Schema::create('committees', function (Blueprint $table) {
                $table->id();
                $table->string('key', 30)->unique(); // redaction | gestion | scientifique
                $table->string('name');
                $table->text('description')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('committee_members')) {
            Schema::create('committee_members', function (Blueprint $table) {
                $table->id();
                $table->foreignId('committee_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('title')->nullable(); // titre (Pr, Dr…)
                $table->string('function')->nullable();
                $table->string('institution')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('documents')) {
            Schema::create('documents', function (Blueprint $table) {
                $table->id();
                $table->string('label');
                $table->string('category', 30)->default('other'); // apa | template | grid | charter | other
                $table->string('path');
                $table->unsignedBigInteger('size')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('journal_settings')) {
            Schema::create('journal_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable(); // JSON pour les valeurs structurées
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : jamais de suppression de table (docs/protection-donnees.md).
    }
};
