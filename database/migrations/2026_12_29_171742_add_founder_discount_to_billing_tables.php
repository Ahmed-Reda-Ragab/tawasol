<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The founder discount of the beta workspaces (P4-14, billing:migrate-beta): the percent off
 * and until when, on the subscription the migration started or found; and on each payment
 * ordered with it, the list price and the percent taken off (amount stays what is paid).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->unsignedTinyInteger('discount_percent')->nullable()->after('gateway_subscription_ref');
            $table->timestamp('discount_ends_at')->nullable()->after('discount_percent');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedInteger('list_amount')->nullable()->after('amount');
            $table->unsignedTinyInteger('discount_percent')->nullable()->after('list_amount');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['discount_percent', 'discount_ends_at']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn(['list_amount', 'discount_percent']);
        });
    }
};
