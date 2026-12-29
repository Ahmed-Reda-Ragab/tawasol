<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The editor's undo history (P2-01): one row per change to a website's sections, with
 * what is needed to take it back. state is the section as it was before an edit or a
 * delete; page_order is the page's section ids before a structural change. section_id
 * has no foreign key on purpose: undoing a delete puts the section back under its id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('section_revisions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('page_id')->constrained('website_pages')->cascadeOnDelete();
            $table->ulid('section_id');
            $table->string('change', 20);
            $table->json('state')->nullable();
            $table->json('page_order')->nullable();
            $table->timestamps();

            $table->index(['website_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('section_revisions');
    }
};
