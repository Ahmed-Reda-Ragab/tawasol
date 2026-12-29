<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the pipeline board records when a lead closes (plan §6.4, §11.3): the
 * value of a won lead in minor units and its currency, the reason a lead was
 * lost, and when it closed. Plus the indexes the leads list filters by (P3-01).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->unsignedBigInteger('value_amount')->nullable()->after('message');
            $table->char('currency', 3)->nullable()->after('value_amount');
            $table->string('lost_reason', 500)->nullable()->after('currency');
            $table->timestamp('closed_at')->nullable()->after('status_changed_at');

            $table->index(['workspace_id', 'created_at']);
            $table->index(['workspace_id', 'website_id', 'created_at']);
            $table->index(['workspace_id', 'service_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'created_at']);
            $table->dropIndex(['workspace_id', 'website_id', 'created_at']);
            $table->dropIndex(['workspace_id', 'service_id', 'created_at']);
            $table->dropColumn(['value_amount', 'currency', 'lost_reason', 'closed_at']);
        });
    }
};
