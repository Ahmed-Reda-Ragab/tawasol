<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every verified webhook a payment gateway sent (plan §9.4), kept once: the unique
 * (gateway, gateway_event_id) makes a repeated delivery a no-op, and processed_at says the
 * event was applied. Platform data: no workspace owns it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('gateway', 20);
            $table->string('gateway_event_id', 191);
            $table->string('type', 60);
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_webhook_events');
    }
};
