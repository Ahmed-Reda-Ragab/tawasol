<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks the workspaces created through the private beta (P2-16): when their owner signed up
 * with an invite. Billing gives them the beta plan while config beta.pro_until allows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table): void {
            $table->timestamp('beta_joined_at')->nullable()->after('content_version');
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table): void {
            $table->dropColumn('beta_joined_at');
        });
    }
};
