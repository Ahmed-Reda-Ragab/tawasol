<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Websites (plan §4.2, §11.3). published_version_id gets its foreign key with
 * website_versions in P1-09.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('websites', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 40)->unique();
            $table->string('preset_key', 40);
            $table->string('template_key', 40);
            $table->string('default_locale', 5);
            $table->json('locales');
            $table->string('status', 20)->default('draft');
            $table->json('theme')->nullable();
            $table->json('settings')->nullable();
            $table->json('seo')->nullable();
            $table->ulid('published_version_id')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('suspended_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('websites');
    }
};
