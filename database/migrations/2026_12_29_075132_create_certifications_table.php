<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The owner's certifications (plan §4.3, P2-02), in the order they choose: who issued
 * them, when (month and year), when they expire, and a link to check the credential.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certifications', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->json('issuer')->nullable();
            $table->unsignedSmallInteger('issued_year')->nullable();
            $table->unsignedTinyInteger('issued_month')->nullable();
            $table->unsignedSmallInteger('expiry_year')->nullable();
            $table->unsignedTinyInteger('expiry_month')->nullable();
            $table->string('credential_url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['workspace_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certifications');
    }
};
