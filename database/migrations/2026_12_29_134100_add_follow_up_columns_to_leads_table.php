<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Follow-ups on leads (P3-05, plan §6.5, §7.2): when to get back to the lead, in UTC,
 * and when its follow-up.due reminder went out for that time, so the scheduled check
 * sends one reminder per due time. Indexed for the "Today" and "Overdue" lists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->timestamp('next_follow_up_at')->nullable()->after('closed_at');
            $table->timestamp('follow_up_reminded_at')->nullable()->after('next_follow_up_at');

            $table->index(['workspace_id', 'next_follow_up_at']);
            $table->index(['next_follow_up_at', 'follow_up_reminded_at']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'next_follow_up_at']);
            $table->dropIndex(['next_follow_up_at', 'follow_up_reminded_at']);
            $table->dropColumn(['next_follow_up_at', 'follow_up_reminded_at']);
        });
    }
};
