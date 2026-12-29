<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One alert to one channel (plan §8.5, §8.6). The unique idempotency key
 * ("lead.created:{lead id}:{channel id}") means a repeated event or a retry
 * never sends twice. last_error is shortened and holds no visitor data.
 * Kept 90 days (plan §13).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('channel_id')->constrained('notification_channels')->cascadeOnDelete();
            $table->string('event', 60);
            $table->string('subject_id', 36);
            $table->string('idempotency_key', 191)->unique();
            $table->string('status', 10)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('last_error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
