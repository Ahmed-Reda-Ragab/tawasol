<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A workspace's subscriptions (P4-03), its history kept: a new subscription is a new row and
 * the one it replaces is ended, so payments keep pointing at what they paid for.
 *
 * current_for holds the workspace id while the row is the workspace's current subscription
 * and is cleared when it ends (ended_at); it is unique, so a workspace never has two current
 * subscriptions, whatever runs at the same time. The status/period index serves the daily
 * billing:advance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->ulid('current_for')->nullable()->unique();
            $table->foreignId('plan_id')->constrained();
            $table->string('status', 20);
            $table->string('billing_mode', 20);
            $table->unsignedTinyInteger('period_months')->nullable();
            $table->char('currency', 3)->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('past_due_since')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('gateway', 20)->nullable();
            $table->string('gateway_customer_ref')->nullable();
            $table->string('gateway_subscription_ref')->nullable();
            $table->timestamps();

            $table->index(['status', 'current_period_end']);
            $table->index(['gateway', 'gateway_subscription_ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
