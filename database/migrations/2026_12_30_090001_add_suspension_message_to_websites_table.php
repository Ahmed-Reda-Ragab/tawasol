<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The reason staff write for the owner of a suspended website (Q6), beside the internal
 * suspended_reason. Null on websites suspended before it existed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table): void {
            $table->string('suspended_message', 500)->nullable()->after('suspended_reason');
        });
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table): void {
            $table->dropColumn('suspended_message');
        });
    }
};
