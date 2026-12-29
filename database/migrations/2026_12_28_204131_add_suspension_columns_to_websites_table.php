<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suspension by staff (P1-20): when it started, and the status to go back to when it is
 * lifted. The status index serves the admin websites list and the owner's banner.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table): void {
            $table->timestamp('suspended_at')->nullable()->after('suspended_reason');
            $table->string('status_before_suspension', 20)->nullable()->after('suspended_at');

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table): void {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn(['suspended_at', 'status_before_suspension']);
        });
    }
};
