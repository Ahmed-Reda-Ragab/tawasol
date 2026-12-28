<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Console;

use App\Modules\Notifications\Actions\HandleTelegramUpdate;
use App\Modules\Notifications\Exceptions\TelegramRequestFailed;
use App\Modules\Notifications\Telegram\TelegramBot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Local development without a public HTTPS address (plan §8.4): long-polls the
 * bot with getUpdates and hands each update to the same handler as the
 * webhook, then sends its reply. The next offset is kept in the cache, so a
 * restart continues where it stopped. Telegram refuses getUpdates while a
 * webhook is set (telegram:set-webhook --remove).
 */
#[Signature('telegram:poll
    {--once : Handle the updates waiting now, then stop}
    {--wait=25 : Seconds each request waits for new updates (0 to 50)}')]
#[Description('Fetch the Telegram bot\'s updates and handle them like the webhook (local development)')]
final class TelegramPollCommand extends Command
{
    public const string OFFSET_KEY = 'telegram:poll:offset';

    private const int CONFLICT = 409;

    public function handle(TelegramBot $bot, HandleTelegramUpdate $updates): int
    {
        if (! $bot->isConfigured()) {
            $this->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_BOT_USERNAME in .env first.');

            return self::FAILURE;
        }

        $once = (bool) $this->option('once');
        $wait = $once ? 0 : max(0, min(50, (int) $this->option('wait')));

        if (! $once) {
            $this->info("Waiting for messages to @{$bot->username()}. Press Ctrl+C to stop.");
        }

        do {
            try {
                $batch = $bot->getUpdates($this->offset(), $wait);
            } catch (TelegramRequestFailed $exception) {
                $this->error($exception->getMessage());

                if ($exception->getCode() === self::CONFLICT) {
                    $this->line('A webhook is set, or another poller runs. Remove the webhook with: php artisan telegram:set-webhook --remove');
                }

                if ($once) {
                    return self::FAILURE;
                }

                sleep(5);

                continue;
            }

            foreach ($batch as $update) {
                $this->handleUpdate($bot, $updates, $update);
            }
        } while (! $once);

        return self::SUCCESS;
    }

    /**
     * @param  array<array-key, mixed>  $update
     */
    private function handleUpdate(TelegramBot $bot, HandleTelegramUpdate $updates, array $update): void
    {
        $updateId = $update['update_id'] ?? null;

        try {
            $reply = $updates->handle($update);

            if ($reply !== null) {
                $bot->sendMessage($reply->chatId, $reply->html);
            }

            $this->line("Update {$this->idText($updateId)}: ".($reply !== null ? 'answered.' : 'handled.'));
        } catch (Throwable $exception) {
            report($exception);
            $this->warn("Update {$this->idText($updateId)} failed: ".$exception->getMessage());
        }

        if (is_int($updateId)) {
            Cache::forever(self::OFFSET_KEY, $updateId + 1);
        }
    }

    private function offset(): ?int
    {
        $offset = Cache::get(self::OFFSET_KEY);

        return is_int($offset) ? $offset : null;
    }

    private function idText(mixed $updateId): string
    {
        return is_int($updateId) ? (string) $updateId : '?';
    }
}
