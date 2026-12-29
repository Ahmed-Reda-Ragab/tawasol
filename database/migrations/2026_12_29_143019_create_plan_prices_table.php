<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a plan costs for 1, 3 or 12 months in each currency, in minor units (piastres,
 * cents). A price removed from config/billing.php is kept, inactive, so old payments
 * still name what they bought.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->char('currency', 3);
            $table->unsignedTinyInteger('period_months');
            $table->unsignedInteger('amount');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['plan_id', 'currency', 'period_months']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_prices');
    }
};
