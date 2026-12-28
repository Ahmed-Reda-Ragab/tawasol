<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Support\Tenancy\BelongsToWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Database\Factories\Modules\Notifications\Models\NotificationChannelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Where a workspace's alerts go (plan §8.1, §8.6). The owner's mail channel is
 * created on the first alert (EnsureOwnerMailChannel); a Telegram channel when
 * the owner connects a chat (LinkTelegramChat, P1-16).
 *
 * A Telegram channel keeps its chat id in the encrypted address and an HMAC of
 * it in address_hash, so every channel of a chat can be found (/stop, blocked
 * bot) without decrypting. It is disabled, never deleted, so its preferences
 * and deliveries survive a reconnect.
 *
 * @property string $id
 * @property string $workspace_id
 * @property int|null $user_id the member it belongs to
 * @property ChannelType $type
 * @property string|null $address an email or a chat id; null for a mail channel that follows its user's account email
 * @property string|null $address_hash HMAC of a Telegram chat id (chatHash())
 * @property Carbon|null $verified_at when the address was confirmed: for Telegram, when the chat was connected
 * @property bool $enabled
 * @property array{hide_contact_details?: bool, chat_name?: string|null}|null $settings
 * @property DisabledReason|null $disabled_reason
 * @property Carbon|null $disabled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read Collection<int, NotificationPreference> $preferences
 */
#[Fillable(['user_id', 'type', 'address', 'verified_at', 'enabled', 'settings', 'disabled_reason', 'disabled_at'])]
class NotificationChannel extends Model
{
    /** @use HasFactory<NotificationChannelFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'enabled' => true,
    ];

    /**
     * The lookup key of a Telegram chat id: keyed with the app key, so the
     * short numeric ids cannot be guessed back from it.
     */
    public static function chatHash(string $chatId): string
    {
        return hash_hmac('sha256', 'telegram:'.$chatId, (string) config('app.key'));
    }

    /**
     * Whether this channel is told about the event: it is enabled, and the event
     * is on for it (an event without a preference row is on).
     */
    public function wants(NotificationEvent $event): bool
    {
        return $this->enabled && $this->eventIsOn($event);
    }

    /**
     * The owner's switch for the event on this channel, whether or not the channel works.
     */
    public function eventIsOn(NotificationEvent $event): bool
    {
        return $this->preferences->firstWhere('event', $event)->enabled ?? true;
    }

    /**
     * A Telegram channel with a chat that may be written to.
     */
    public function isConnectedTelegram(): bool
    {
        return $this->type === ChannelType::Telegram && $this->enabled && $this->address !== null;
    }

    /**
     * The "hide contact details" option (plan §8.3): alerts leave out the phone and email.
     */
    public function hidesContactDetails(): bool
    {
        return (bool) ($this->settings['hide_contact_details'] ?? false);
    }

    /**
     * The Telegram chat's name as it was when connected, for the settings page.
     */
    public function chatName(): ?string
    {
        $name = $this->settings['chat_name'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * The language alerts are written in: the member's own choice, else the workspace's.
     */
    public function recipientLocale(WorkspaceContext $workspace): Locale
    {
        return Locale::tryFrom((string) $this->user?->preferredLocale()) ?? $workspace->defaultLocale;
    }

    /**
     * The time zone alert times are shown in: the member's, else the workspace's.
     */
    public function recipientTimezone(WorkspaceContext $workspace): string
    {
        return $this->user->timezone ?? $workspace->timezone;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<NotificationPreference, $this>
     */
    public function preferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class, 'channel_id');
    }

    /**
     * Keeps address_hash in step with a Telegram channel's chat id.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $channel): void {
            if ($channel->isDirty(['address', 'type'])) {
                $channel->address_hash = $channel->type === ChannelType::Telegram && $channel->address !== null
                    ? self::chatHash($channel->address)
                    : null;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ChannelType::class,
            'address' => 'encrypted',
            'verified_at' => 'datetime',
            'enabled' => 'boolean',
            'settings' => 'array',
            'disabled_reason' => DisabledReason::class,
            'disabled_at' => 'datetime',
        ];
    }
}
