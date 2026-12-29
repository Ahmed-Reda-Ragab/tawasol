<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The owner's notes on a contact or one of their leads (P3-04, plan §11.2). The
 * body is encrypted at rest, like the form answers. Each note has one
 * note_added entry on the timeline, removed with the note.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_notes', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('contact_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('lead_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::table('crm_activities', function (Blueprint $table): void {
            $table->foreignUlid('note_id')->nullable()->after('contact_id')->constrained('crm_notes')->cascadeOnDelete();

            $table->index(['contact_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::table('crm_activities', function (Blueprint $table): void {
            $table->dropIndex(['contact_id', 'occurred_at']);
            $table->dropConstrainedForeignId('note_id');
        });

        Schema::dropIfExists('crm_notes');
    }
};
