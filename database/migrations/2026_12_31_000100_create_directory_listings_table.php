<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Websites whose owner chose to appear in the professionals directory (/explore). A row means
 * consent: leaving deletes it. removed_at is set when staff took the website out, which the
 * owner cannot undo. search_text, score and revision are derived (RefreshListing).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directory_listings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('governorate', 30)->nullable();
            $table->boolean('works_online')->default(false);
            $table->text('search_text')->nullable();
            $table->unsignedTinyInteger('score')->default(0);
            $table->unsignedInteger('revision')->default(1);
            $table->boolean('is_demo')->default(false);
            $table->timestamp('listed_at');
            $table->timestamp('removed_at')->nullable();
            $table->string('removed_reason')->nullable();
            $table->timestamps();

            $table->index(['category', 'governorate']);
            $table->index(['score', 'listed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('directory_listings');
    }
};
