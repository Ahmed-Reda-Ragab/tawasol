<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One client review per lead: first the invitation (only the hash of its link), then what the
 * client wrote. submitted_at is also when they agreed to its publication.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('lead_id')->unique()->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->string('locale', 5);
            $table->unsignedTinyInteger('requests_count')->default(1);
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('body')->nullable();
            $table->string('display_name', 80)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['website_id', 'published_at']);
            $table->index(['workspace_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
