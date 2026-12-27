<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One professional profile per workspace (plan §4.3). Translated fields are JSON
 * keyed by locale (ADR-008); the avatar is a media item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_profiles', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->json('headline')->nullable();
            $table->json('bio')->nullable();
            $table->json('location')->nullable();
            $table->string('public_email')->nullable();
            $table->string('public_phone', 32)->nullable();
            $table->json('social_links')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_profiles');
    }
};
