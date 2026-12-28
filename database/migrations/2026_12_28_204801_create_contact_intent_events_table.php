<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A visitor's move to contact the owner outside a form (P1-44): today a click on a
 * WhatsApp button of a published website. No personal data: the IP is kept as a hash.
 *
 * section_id has no foreign key: the published snapshot can name a section the owner
 * has since removed from the draft.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_intent_events', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->nullable()->constrained()->nullOnDelete();
            $table->ulid('section_id')->nullable();
            $table->string('kind', 30);
            $table->string('locale', 5);
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['workspace_id', 'kind', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_intent_events');
    }
};
