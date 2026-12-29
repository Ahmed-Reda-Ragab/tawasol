<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invite codes for the private beta (P2-16). Staff create them in /admin/invites; a waitlist
 * approval creates a single-use one. Sign-up takes one use, in the transaction that creates
 * the account, so used_count never passes max_uses. Platform data: no workspace owns it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beta_invites', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('code', 32)->unique();
            $table->unsignedInteger('max_uses')->default(1);
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beta_invites');
    }
};
