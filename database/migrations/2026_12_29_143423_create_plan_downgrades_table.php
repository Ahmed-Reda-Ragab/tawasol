<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A plan that drops (P4-05, plan §9.3): from_plan to to_plan from takes_effect_at. Until
 * enforce_at the owner picks which websites stay published (keep_website_ids, chosen_at);
 * then billing:advance unpublishes the ones over the limit, keeping the chosen ones, else
 * the most recently published (enforced_at, unpublished_count). Nothing is deleted. A plan
 * that rises again first cancels it (canceled_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_downgrades', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_plan', 40);
            $table->string('to_plan', 40);
            $table->timestamp('takes_effect_at');
            $table->timestamp('enforce_at')->index();
            $table->json('keep_website_ids')->nullable();
            $table->timestamp('chosen_at')->nullable();
            $table->timestamp('enforced_at')->nullable();
            $table->unsignedInteger('unpublished_count')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_downgrades');
    }
};
