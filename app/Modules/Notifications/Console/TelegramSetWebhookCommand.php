<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Console;

use App\Modules\Notifications\Exceptions\TelegramRequestFailed;
use App\Modules\Notifications\Telegram\TelegramBot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Registers the bot's webhook on a server (plan §8.4): Telegram then posts
 * every update to the telegram.webhook route with TELEGRAM_WEBHOOK_SECRET in
 * the X-Telegram-Bot-Api-Secret-Token header. Run it once per environment
 * after deploying, and again when the address or the secret changes.
 */
#[Signature('telegram:set-webhook
    {url? : The public HTTPS address of the webhook (default: the telegram.webhook route on APP_URL)}
    {--remove : Remove the webhook instead, to use telegram:poll}')]
#[Description('Register the Telegram bot\'s webhook, with its secret, or remove it')]
final class TelegramSetWebhookCommand extends Command
{
    public function handle(TelegramBot $bot): int
    {
        if (! $bot->isConfigured()) {
            $this->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_BOT_USERNAME in .env first.');

            return self::FAILURE;
        }

        if ($this->option('remove')) {
            return $this->callTelegram(fn () => $bot->deleteWebhook(), "The webhook of @{$bot->username()} is removed; telegram:poll can be used now.");
        }

        $secret = trim((string) config('services.telegram.webhook_secret'));

        if (preg_match('/^[A-Za-z0-9_-]{1,256}$/', $secret) !== 1) {
            $this->error('Set TELEGRAM_WEBHOOK_SECRET to 1–256 characters of A–Z a–z 0–9 _ - first, for example the output of: php -r "echo bin2hex(random_bytes(32));"');

            return self::FAILURE;
        }

        $argument = $this->argument('url');
        $url = is_string($argument) && $argument !== ''
            ? $argument
            : rtrim((string) config('app.url'), '/').route('telegram.webhook', absolute: false);

        if (! str_starts_with($url, 'https://')) {
            $this->error("Telegram only posts to HTTPS addresses, not {$url}. Set APP_URL, or give the address. Locally, use telegram:poll instead.");

            return self::FAILURE;
        }

        return $this->callTelegram(fn () => $bot->setWebhook($url, $secret), "Telegram now posts the updates of @{$bot->username()} to {$url}.");
    }

    /**
     * @param  callable(): void  $request
     */
    private function callTelegram(callable $request, string $success): int
    {
        try {
            $request();
        } catch (TelegramRequestFailed $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($success);

        return self::SUCCESS;
    }
}
