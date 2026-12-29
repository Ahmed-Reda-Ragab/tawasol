<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Visitors' reports about a public website (plan §13, P1-21), reviewed by staff.
 * website_slug keeps the address that was reported, even after the website changes
 * it or is deleted. The visitor's IP is kept only as a keyed hash.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abuse_reports', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('website_id')->nullable()->constrained()->nullOnDelete();
            $table->string('website_slug', 40);
            $table->string('reason', 20);
            $table->text('details')->nullable();
            $table->string('reporter_email')->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->string('status', 10)->default('open');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abuse_reports');
    }
};
