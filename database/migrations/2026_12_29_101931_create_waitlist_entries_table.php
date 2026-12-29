<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * People waiting for the private beta (P2-16), in waitlist mode: one per email, in the
 * language they asked in. Approving one makes a single-use invite (invite_id) and emails it.
 * Platform data: no workspace owns it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waitlist_entries', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('email')->unique();
            $table->string('name', 120);
            $table->string('profession', 120);
            $table->string('locale', 5);
            $table->string('status', 10)->default('waiting');
            $table->foreignUlid('invite_id')->nullable()->constrained('beta_invites')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
    }
};
