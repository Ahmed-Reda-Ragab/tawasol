<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payments (P4-06): one per checkout or renewal, in minor units. reference is the code the
 * owner writes on a manual transfer; receipt_number is given when the payment is paid,
 * {prefix}-{year}-{000123} in sequence per year (receipt_counters). confirmed_by is the staff
 * member who marked a manual payment paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->unsignedInteger('amount');
            $table->char('currency', 3);
            $table->unsignedTinyInteger('period_months');
            $table->string('billing_mode', 20);
            $table->string('status', 20);
            $table->string('gateway', 20);
            $table->string('gateway_ref')->nullable();
            $table->string('reference', 20)->unique();
            $table->string('receipt_number', 30)->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['gateway', 'gateway_ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
