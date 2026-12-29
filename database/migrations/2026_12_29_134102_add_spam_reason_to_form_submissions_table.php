<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Why a submission was held as spam (P3-08): the honeypot, sent too fast, a blocked
 * email or IP, or too many links. The spam folder lists the held submissions by
 * workspace, newest first, and the purge removes them after 30 days.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->string('spam_reason', 20)->nullable()->after('spam_verdict');

            $table->index(['workspace_id', 'spam_verdict', 'created_at']);
            $table->index(['spam_verdict', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'spam_verdict', 'created_at']);
            $table->dropIndex(['spam_verdict', 'created_at']);
            $table->dropColumn('spam_reason');
        });
    }
};
