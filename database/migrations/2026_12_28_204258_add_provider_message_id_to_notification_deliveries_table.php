<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The id the provider gave the sent message (plan §8.6): Telegram's message_id,
 * or the mail transport's Message-ID, to trace a delivery with the provider.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_deliveries', function (Blueprint $table): void {
            $table->string('provider_message_id', 191)->nullable()->after('attempts');
        });
    }

    public function down(): void
    {
        Schema::table('notification_deliveries', function (Blueprint $table): void {
            $table->dropColumn('provider_message_id');
        });
    }
};
