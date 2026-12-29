<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The owner's education (plan §4.3, P2-02), in the order they choose. Texts are JSON
 * keyed by locale (ADR-008); the years are optional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->json('degree');
            $table->json('institution')->nullable();
            $table->json('field')->nullable();
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('start_year')->nullable();
            $table->unsignedSmallInteger('end_year')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['workspace_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education');
    }
};
