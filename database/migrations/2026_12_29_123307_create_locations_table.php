<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The places the owner receives clients (P3-15), in the order they choose: a name and an
 * address per language, a map link, a phone number, and the working hours of each weekday
 * (null when the location publishes none).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->json('address')->nullable();
            $table->string('map_url', 500)->nullable();
            $table->string('phone', 30)->nullable();
            $table->json('hours')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['workspace_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
