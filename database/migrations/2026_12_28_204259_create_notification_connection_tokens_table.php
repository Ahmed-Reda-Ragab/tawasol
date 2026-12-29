<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-time Telegram connection tokens (P1-16, plan §8.4, §8.6). Only the
 * SHA-256 hash of the token is stored; it expires after 15 minutes and is
 * consumed by the first /start that uses it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_connection_tokens', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_connection_tokens');
    }
};
