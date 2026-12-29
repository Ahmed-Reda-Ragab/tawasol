<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Appointment requests (plan §7.3, P3-16): what the visitor asked for (a day, a time of day or
 * a time, a service, notes kept encrypted), and what the owner decided (the confirmed start
 * in UTC with its time zone and length, or another time proposed). One per lead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('lead_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUlid('contact_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('requested');
            $table->date('preferred_date');
            $table->string('time_preference', 20)->nullable();
            $table->string('preferred_time', 5)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('sensitive')->default(false);
            $table->string('locale', 5)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->timestamp('proposed_at')->nullable();
            $table->string('timezone', 64)->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status', 'preferred_date']);
            $table->index(['workspace_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
