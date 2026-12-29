<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationConnectionToken;
use App\Modules\Notifications\Telegram\TelegramAvailability;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Support\Facades\Log;

/**
 * Links a private chat to the workspace and member that asked for the token
 * (P1-16, plan §8.4 step 6), from the /start <token> Telegram sent.
 *
 * The token must match a stored hash, be unexpired and unused; it is consumed
 * with one conditional update, so two /start messages with the same token
 * link at most once. The member's Telegram channel is created, or re-enabled
 * with the new chat: its preferences and options are kept.
 *
 * System code: it finds the token whatever workspace is current, then works
 * inside the token's workspace.
 */
final class LinkTelegramChat
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly TelegramAvailability $telegram,
    ) {}

    /**
     * @return NotificationChannel|null the linked channel, with its user; null for a wrong, expired or used token
     */
    public function handle(string $token, string $chatId, ?string $chatName): ?NotificationChannel
    {
        if (preg_match('/^[A-Za-z0-9_-]{43}$/', $token) !== 1) {
            return null;
        }

        $record = NotificationConnectionToken::withoutWorkspaceScope()
            ->where('token_hash', NotificationConnectionToken::hash($token))
            ->first();

        if ($record === null || ! $record->isUsable() || ! $this->consume($record)) {
            return null;
        }

        $workspace = $this->workspaces->find($record->workspace_id);

        if ($workspace === null || ! $this->telegram->isAllowedIn($workspace)) {
            return null;
        }

        return $this->current->runAs($workspace, function () use ($record, $chatId, $chatName): NotificationChannel {
            $channel = NotificationChannel::query()->firstOrNew(['user_id' => $record->user_id, 'type' => ChannelType::Telegram]);

            $channel->fill([
                'address' => $chatId,
                'verified_at' => now(),
                'enabled' => true,
                'disabled_reason' => null,
                'disabled_at' => null,
                'settings' => ['hide_contact_details' => $channel->hidesContactDetails(), 'chat_name' => $chatName],
            ])->save();

            Log::channel('ops')->info('Telegram channel connected.', [
                'channel_id' => $channel->id,
                'workspace_id' => $channel->workspace_id,
            ]);

            return $channel->load('user');
        });
    }

    /**
     * Marks the token used, unless another request did it first.
     */
    private function consume(NotificationConnectionToken $record): bool
    {
        return NotificationConnectionToken::withoutWorkspaceScope()
            ->whereKey($record->id)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->update(['consumed_at' => now()]) === 1;
    }
}
