<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inquiries from contacts, with their pipeline status (plan §6.1, §6.4, §11.3).
 * A lead belongs to the workspace, not to a website (§6.6): it outlives the
 * website, service or submission it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('contact_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->nullable()->constrained()->nullOnDelete();
            $table->string('origin', 20);
            $table->string('form_type', 30)->nullable();
            $table->string('status', 20)->default('new');
            $table->foreignUlid('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('submission_id')->nullable()->constrained('form_submissions')->nullOnDelete();
            $table->text('message')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['workspace_id', 'status', 'created_at']);
        });

        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->foreign('lead_id')->references('id')->on('leads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->dropForeign(['lead_id']);
        });

        Schema::dropIfExists('leads');
    }
};
