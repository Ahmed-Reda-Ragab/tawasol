<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which events a channel is told about (plan §8.6). Without a row an event is
 * on, so a row is written only when the owner changes it (P1-18).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('channel_id')->constrained('notification_channels')->cascadeOnDelete();
            $table->string('event', 60);
            $table->boolean('enabled');
            $table->timestamps();

            $table->unique(['channel_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
