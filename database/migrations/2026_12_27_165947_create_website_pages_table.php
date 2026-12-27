<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A website's pages (plan §11.3). The MVP has one page, "home", with anchor navigation (D9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_pages', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->constrained()->cascadeOnDelete();
            $table->string('key', 40);
            $table->json('slug')->nullable();
            $table->json('title')->nullable();
            $table->json('seo')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->unique(['website_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_pages');
    }
};
