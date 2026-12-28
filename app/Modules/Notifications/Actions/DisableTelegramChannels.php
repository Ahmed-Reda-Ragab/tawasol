<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Models\NotificationChannel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Stops every enabled channel of a Telegram chat (plan §8.4): after /stop, when
 * the owner blocks the bot (my_chat_member "kicked"), or when Telegram refuses
 * a message (403). The chat id is kept, so the owner sees why on the settings
 * page; sending resumes only after they connect again.
 *
 * System code: a chat may be connected to several workspaces, and an update
 * from Telegram has no workspace, so it reads across them.
 */
final class DisableTelegramChannels
{
    /**
     * @return Collection<int, NotificationChannel> the channels it stopped, with their users
     */
    public function handle(string $chatId, DisabledReason $reason): Collection
    {
        $channels = NotificationChannel::withoutWorkspaceScope()
            ->with('user')
            ->where('type', ChannelType::Telegram)
            ->where('address_hash', NotificationChannel::chatHash($chatId))
            ->where('enabled', true)
            ->get();

        foreach ($channels as $channel) {
            $channel->update(['enabled' => false, 'disabled_reason' => $reason, 'disabled_at' => now()]);

            Log::channel('ops')->info('Telegram channel disabled.', [
                'channel_id' => $channel->id,
                'workspace_id' => $channel->workspace_id,
                'reason' => $reason->value,
            ]);
        }

        return $channels;
    }
}
