<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The plans a workspace can be on (P4-03, plan §9). Filled by billing:sync-plans from
 * config/plans.php (the keys) and config/billing.php (order, visibility, prices); the name
 * is kept per language. Platform data: no workspace owns it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 40)->unique();
            $table->json('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_public')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
