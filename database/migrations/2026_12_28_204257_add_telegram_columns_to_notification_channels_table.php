<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a Telegram channel needs (P1-16, plan §8.4, §8.6):
 *
 * - address_hash: an HMAC of the chat id. The address itself is encrypted, so
 *   this is how /stop and a blocked bot find every channel of a chat.
 * - settings: the channel's options and labels (hide_contact_details, chat_name).
 * - disabled_reason, disabled_at: why and when the channel stopped (stopped,
 *   blocked, disconnected), shown to the owner on the settings page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_channels', function (Blueprint $table): void {
            $table->string('address_hash', 64)->nullable()->after('address');
            $table->json('settings')->nullable()->after('enabled');
            $table->string('disabled_reason', 20)->nullable()->after('settings');
            $table->timestamp('disabled_at')->nullable()->after('disabled_reason');

            $table->index(['type', 'address_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('notification_channels', function (Blueprint $table): void {
            $table->dropIndex(['type', 'address_hash']);
            $table->dropColumn(['address_hash', 'settings', 'disabled_reason', 'disabled_at']);
        });
    }
};
