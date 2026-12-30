<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The paid payments of purged workspaces, kept for the accounts without personal data (Q13):
 * no workspace, person or bank reference. The plan is its key, so a plan can still go.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_records', function (Blueprint $table): void {
            $table->id();
            $table->string('receipt_number', 30)->unique();
            $table->string('plan');
            $table->unsignedInteger('amount');
            $table->unsignedInteger('list_amount')->nullable();
            $table->unsignedTinyInteger('discount_percent')->nullable();
            $table->char('currency', 3);
            $table->unsignedTinyInteger('period_months');
            $table->string('gateway', 20);
            $table->timestamp('paid_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_records');
    }
};
