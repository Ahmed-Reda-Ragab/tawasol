<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Published versions of a website (plan §5.8, §11.3, P1-09). Each publish writes one
 * row with a snapshot of everything the public page renders; rows are never changed.
 * content_hash fingerprints the snapshot, so the dashboard can tell when the draft
 * has changes that are not published yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_versions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->json('snapshot');
            $table->char('content_hash', 64);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at');

            $table->unique(['website_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_versions');
    }
};
