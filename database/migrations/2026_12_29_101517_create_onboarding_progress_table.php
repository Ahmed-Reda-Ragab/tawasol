<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a workspace stands in the onboarding wizard (P2-12), one row per workspace, so a
 * reload or a later visit resumes on the right step. step is the furthest step reached;
 * choices keeps the answers that are not stored anywhere else yet (the website languages,
 * the preset and the theme) and the ids of the services the wizard created. website_id is
 * the website it generated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('onboarding_progress', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('step', 20);
            $table->json('choices')->nullable();
            $table->foreignUlid('website_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('skipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('onboarding_progress');
    }
};
