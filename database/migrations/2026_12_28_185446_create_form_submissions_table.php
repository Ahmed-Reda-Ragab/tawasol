<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a visitor sent through a website form, stored before anything else
 * (plan §6.1, §6.2, Principle 9). The answers are encrypted (§11.1) and keep
 * each label as it was at submit time.
 *
 * page_id, section_id and service_id are references without foreign keys: the
 * published snapshot can name a section the owner has since removed from the
 * draft, and a foreign key would then refuse the visitor's submission.
 * processed_at stays null while the contact and lead are still to be created.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_submissions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->nullable()->constrained()->nullOnDelete();
            $table->ulid('page_id')->nullable();
            $table->ulid('section_id')->nullable();
            $table->string('form_type', 30);
            $table->string('locale', 5);
            $table->mediumText('answers');
            $table->ulid('service_id')->nullable();
            $table->string('utm_source')->nullable();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('utm_term')->nullable();
            $table->string('utm_content')->nullable();
            $table->string('referrer', 1000)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('spam_verdict', 10)->default('clean');
            $table->timestamp('processed_at')->nullable();
            $table->foreignUlid('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->ulid('lead_id')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
    }
};
