<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Internal product analytics (plan §11.3, §16, P1-19): one row per thing a user or a
 * visitor did (signed_up, website_published, lead_received…). properties never holds
 * personal data. Rows outlive a deleted workspace or user, without the link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('workspace_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 60);
            $table->json('properties')->nullable();
            $table->timestamp('occurred_at');

            $table->index(['name', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_events');
    }
};
