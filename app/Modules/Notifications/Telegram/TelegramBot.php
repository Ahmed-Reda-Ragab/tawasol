<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Telegram;

use App\Modules\Notifications\Exceptions\TelegramChatUnavailable;
use App\Modules\Notifications\Exceptions\TelegramRateLimited;
use App\Modules\Notifications\Exceptions\TelegramRequestFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * The Bot API calls Tawasol makes (plan §8.4), through Laravel's HTTP client
 * with short timeouts. Reads config('services.telegram') on every call, so a
 * missing token simply turns Telegram off.
 *
 * Every failure becomes a TelegramRequestFailed (or its 403 and 429 kinds)
 * whose message leaves out the request address, because the address holds
 * the bot token.
 */
final class TelegramBot
{
    private const string API = 'https://api.telegram.org';

    private const int TIMEOUT_SECONDS = 10;

    /**
     * The updates the bot listens to: private messages (/start, /stop) and its
     * own membership in a chat (blocked or not).
     *
     * @var list<string>
     */
    public const array UPDATES = ['message', 'my_chat_member'];

    /**
     * Whether a bot is set up: a token to call the API with and a username for the deep link.
     */
    public function isConfigured(): bool
    {
        return $this->token() !== '' && $this->username() !== '';
    }

    public function username(): string
    {
        return ltrim(trim((string) config('services.telegram.bot_username')), '@');
    }

    /**
     * The link that opens the bot and sends /start with the token (at most 64 characters of A–Z a–z 0–9 _ -).
     */
    public function deepLink(string $startToken): string
    {
        return 'https://t.me/'.rawurlencode($this->username()).'?start='.rawurlencode($startToken);
    }

    /**
     * Sends an HTML message without a link preview.
     *
     * @return string the message id Telegram gave it
     *
     * @throws TelegramRequestFailed
     */
    public function sendMessage(string $chatId, string $html): string
    {
        $result = $this->call('sendMessage', self::message($chatId, $html));

        return is_array($result) ? (string) ($result['message_id'] ?? '') : '';
    }

    /**
     * Long-polls for updates (local development, telegram:poll).
     *
     * @return list<array<string, mixed>>
     *
     * @throws TelegramRequestFailed
     */
    public function getUpdates(?int $offset, int $timeoutSeconds): array
    {
        $result = $this->call('getUpdates', array_filter([
            'offset' => $offset,
            'timeout' => $timeoutSeconds,
            'allowed_updates' => self::UPDATES,
        ], static fn (mixed $value): bool => $value !== null), $timeoutSeconds + self::TIMEOUT_SECONDS);

        return is_array($result) ? array_values(array_filter($result, is_array(...))) : [];
    }

    /**
     * Tells Telegram to post updates to the URL with the secret in the X-Telegram-Bot-Api-Secret-Token header.
     *
     * @throws TelegramRequestFailed
     */
    public function setWebhook(string $url, string $secret): void
    {
        $this->call('setWebhook', ['url' => $url, 'secret_token' => $secret, 'allowed_updates' => self::UPDATES]);
    }

    /**
     * Stops the webhook, so getUpdates works again.
     *
     * @throws TelegramRequestFailed
     */
    public function deleteWebhook(): void
    {
        $this->call('deleteWebhook', []);
    }

    /**
     * The sendMessage parameters for an HTML message; also the body of a webhook reply.
     *
     * @return array{chat_id: string, text: string, parse_mode: string, link_preview_options: array{is_disabled: bool}}
     */
    public static function message(string $chatId, string $html): array
    {
        return [
            'chat_id' => $chatId,
            'text' => $html,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['is_disabled' => true],
        ];
    }

    /**
     * @param  array<string, mixed>  $parameters
     *
     * @throws TelegramRequestFailed
     */
    private function call(string $method, array $parameters, int $timeoutSeconds = self::TIMEOUT_SECONDS): mixed
    {
        if (! $this->isConfigured()) {
            throw TelegramRequestFailed::notConfigured();
        }

        try {
            $response = Http::baseUrl(self::API)
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout($timeoutSeconds)
                ->post('/bot'.$this->token().'/'.$method, $parameters);
        } catch (ConnectionException) {
            throw TelegramRequestFailed::unreachable($method);
        }

        $body = $response->json();
        $body = is_array($body) ? $body : [];

        if ($response->successful() && ($body['ok'] ?? false) === true) {
            return $body['result'] ?? null;
        }

        $code = is_int($body['error_code'] ?? null) ? $body['error_code'] : $response->status();
        $description = Str::limit(trim((string) preg_replace('/\s+/u', ' ', (string) ($body['description'] ?? ''))), 200);

        throw match (true) {
            $code === 429 => TelegramRateLimited::after($method, (int) ($body['parameters']['retry_after'] ?? 30), $description),
            $code === 403, $code === 400 && Str::contains($description, 'chat not found', ignoreCase: true) => TelegramChatUnavailable::refused($method, $code, $description),
            default => TelegramRequestFailed::answered($method, $code, $description),
        };
    }

    private function token(): string
    {
        return trim((string) config('services.telegram.bot_token'));
    }
}
