<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Enums\Locale;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Telegram\TelegramHtml;
use App\Modules\Notifications\Telegram\TelegramReply;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Answers one update from the bot (P1-16, plan §8.4), whether it came by the
 * webhook or by telegram:poll:
 *
 * - /start <token> links the chat (LinkTelegramChat) and confirms in the
 *   owner's language; a wrong, expired or used token gets a polite answer and
 *   links nothing.
 * - /start alone and any other text explain how to connect.
 * - /stop, and a my_chat_member update showing the bot was blocked, stop the
 *   chat's channels.
 *
 * Private chats only; groups are ignored. An update id is handled once, so a
 * resent update never links or answers twice. Replies to strangers use their
 * Telegram language when Tawasol speaks it.
 */
final class HandleTelegramUpdate
{
    private const string SEEN_KEY = 'telegram:update:';

    public function __construct(
        private readonly LinkTelegramChat $link,
        private readonly DisableTelegramChannels $disable,
        private readonly WorkspaceResolver $workspaces,
    ) {}

    /**
     * @param  array<array-key, mixed>  $update  the decoded Update object
     */
    public function handle(array $update): ?TelegramReply
    {
        $updateId = $update['update_id'] ?? null;

        if (! is_int($updateId) || ! Cache::add(self::SEEN_KEY.$updateId, true, now()->addDay())) {
            return null;
        }

        if (is_array($update['my_chat_member'] ?? null)) {
            $this->membershipChanged($update['my_chat_member']);

            return null;
        }

        $message = $update['message'] ?? null;
        $chatId = is_array($message) ? $this->privateChatId($message['chat'] ?? null) : null;

        if (! is_array($message) || $chatId === null) {
            return null;
        }

        $from = is_array($message['from'] ?? null) ? $message['from'] : [];
        $language = Locale::tryFrom(Str::lower(Str::substr((string) ($from['language_code'] ?? ''), 0, 2))) ?? Locale::default();
        [$command, $argument] = $this->command(is_string($message['text'] ?? null) ? $message['text'] : '');

        return match (true) {
            $command === '/start' && $argument !== '' => $this->start($chatId, $argument, $from, $language),
            $command === '/start' => $this->reply($chatId, 'welcome', $language),
            $command === '/stop' => $this->stop($chatId, $language),
            default => $this->reply($chatId, 'help', $language),
        };
    }

    /**
     * @param  array<array-key, mixed>  $from
     */
    private function start(string $chatId, string $token, array $from, Locale $language): TelegramReply
    {
        $channel = $this->link->handle($token, $chatId, $this->chatName($from));
        $workspace = $channel !== null ? $this->workspaces->find($channel->workspace_id) : null;

        if ($channel === null || $workspace === null) {
            return $this->reply($chatId, 'invalid_link', $language);
        }

        return $this->reply($chatId, 'connected', $channel->recipientLocale($workspace), ['workspace' => $workspace->name]);
    }

    private function stop(string $chatId, Locale $language): TelegramReply
    {
        $channel = $this->disable->handle($chatId, DisabledReason::Stopped)->first();
        $workspace = $channel instanceof NotificationChannel ? $this->workspaces->find($channel->workspace_id) : null;

        return $this->reply($chatId, 'stopped', $channel !== null && $workspace !== null ? $channel->recipientLocale($workspace) : $language);
    }

    /**
     * Blocking the bot in a private chat makes its status "kicked".
     *
     * @param  array<array-key, mixed>  $change
     */
    private function membershipChanged(array $change): void
    {
        $chatId = $this->privateChatId($change['chat'] ?? null);
        $status = is_array($change['new_chat_member'] ?? null) ? ($change['new_chat_member']['status'] ?? null) : null;

        if ($chatId !== null && in_array($status, ['kicked', 'left'], true)) {
            $this->disable->handle($chatId, DisabledReason::Blocked);
        }
    }

    /**
     * The chat id of a private chat; null for groups, channels and malformed chats.
     */
    private function privateChatId(mixed $chat): ?string
    {
        if (! is_array($chat) || ($chat['type'] ?? null) !== 'private' || ! is_int($chat['id'] ?? null)) {
            return null;
        }

        return (string) $chat['id'];
    }

    /**
     * "/start abc" → ["/start", "abc"]; "/start@TawasolBot abc" too. Plain text → ["", ""].
     *
     * @return array{0: string, 1: string}
     */
    private function command(string $text): array
    {
        if (preg_match('~^(/[A-Za-z_]+)(?:@\w+)?(?:\s+(\S+))?~u', trim($text), $matches) !== 1) {
            return ['', ''];
        }

        return [Str::lower($matches[1]), $matches[2] ?? ''];
    }

    /**
     * The sender's name as the settings page shows it: "Ahmed Reda (@ahmed)".
     *
     * @param  array<array-key, mixed>  $from
     */
    private function chatName(array $from): ?string
    {
        $name = trim(implode(' ', array_filter([
            is_string($from['first_name'] ?? null) ? $from['first_name'] : null,
            is_string($from['last_name'] ?? null) ? $from['last_name'] : null,
        ])));
        $username = is_string($from['username'] ?? null) ? '@'.$from['username'] : null;

        $label = match (true) {
            $name !== '' && $username !== null => "{$name} ({$username})",
            $name !== '' => $name,
            default => $username,
        };

        return $label !== null ? Str::limit((string) preg_replace('/\s+/u', ' ', $label), 80) : null;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function reply(string $chatId, string $key, Locale $locale, array $replace = []): TelegramReply
    {
        return new TelegramReply($chatId, TelegramHtml::escape(__('notifications.telegram.bot.'.$key, $replace, $locale->value)));
    }
}
