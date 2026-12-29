<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deleting a workspace (P3-13): when the owner asked, who asked, and when the grace
 * period ends and the scheduled purge may delete it. The purge_after index serves
 * that daily purge.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table): void {
            $table->timestamp('deletion_requested_at')->nullable()->after('content_version');
            $table->foreignId('deletion_requested_by')->nullable()->after('deletion_requested_at')->constrained('users')->nullOnDelete();
            $table->timestamp('purge_after')->nullable()->after('deletion_requested_by')->index();
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('deletion_requested_by');
            $table->dropIndex(['purge_after']);
            $table->dropColumn(['deletion_requested_at', 'purge_after']);
        });
    }
};
