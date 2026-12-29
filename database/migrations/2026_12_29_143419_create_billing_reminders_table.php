<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The billing emails already sent (S16-03): the unique (subscription, kind, key) keeps each
 * reminder to one email, even when billing:advance runs twice.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->string('key', 100);
            $table->timestamps();

            $table->unique(['subscription_id', 'kind', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_reminders');
    }
};
