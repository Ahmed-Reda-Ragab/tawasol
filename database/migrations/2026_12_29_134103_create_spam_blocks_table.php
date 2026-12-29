<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The workspace's block list (P3-08): an email (trimmed and lowercased) or the hash of an
 * IP address whose submissions go straight to the spam folder. The raw IP is never known.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spam_blocks', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('value');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'type', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spam_blocks');
    }
};
