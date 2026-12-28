<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Models\User;
use App\Modules\Notifications\Models\NotificationConnectionToken;
use App\Modules\Notifications\Telegram\TelegramBot;
use Illuminate\Database\Eloquent\Builder;

/**
 * Starts connecting Telegram (P1-16, plan §8.4 steps 2–3): a one-time token of
 * 32 random bytes, base64url (43 characters, fits Telegram's start parameter),
 * stored only as its SHA-256 hash, valid for 15 minutes. Any earlier token of
 * the member is deleted, so only the newest link works; expired tokens of the
 * workspace go too.
 *
 * Runs in the current workspace. The plain token leaves only inside the deep link.
 */
final class IssueTelegramLink
{
    public function __construct(private readonly TelegramBot $bot) {}

    /**
     * @return string the deep link https://t.me/{bot}?start={token}
     */
    public function handle(User $member): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        NotificationConnectionToken::query()
            ->where(static fn (Builder $query): Builder => $query
                ->where('user_id', $member->getKey())
                ->orWhere('expires_at', '<=', now()))
            ->delete();

        NotificationConnectionToken::query()->create([
            'user_id' => $member->getKey(),
            'token_hash' => NotificationConnectionToken::hash($token),
            'expires_at' => now()->addMinutes(NotificationConnectionToken::TTL_MINUTES),
        ]);

        return $this->bot->deepLink($token);
    }
}
