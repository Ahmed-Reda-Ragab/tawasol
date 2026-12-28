<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The people who contacted the workspace (plan §6.1, §11.3), one row per person:
 * a new submission is matched by normalized email or E.164 phone. Not unique on
 * purpose: filling a missing phone into one contact must never fail because an
 * older duplicate already holds it (Principle 9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('email_normalized')->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('phone_e164', 20)->nullable();
            $table->string('locale', 5)->nullable();
            $table->string('lifecycle_stage', 20)->default('lead');
            $table->string('source_origin', 20);
            $table->foreignUlid('source_website_id')->nullable()->constrained('websites')->nullOnDelete();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'email_normalized']);
            $table->index(['workspace_id', 'phone_e164']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
