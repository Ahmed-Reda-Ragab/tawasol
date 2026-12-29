<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Models\User;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Support\Tenancy\BelongsToWorkspace;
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
 * created on the first alert (EnsureOwnerMailChannel); Telegram arrives with P1-16.
 *
 * @property string $id
 * @property string $workspace_id
 * @property int|null $user_id the member it belongs to
 * @property ChannelType $type
 * @property string|null $address an email or a chat id; null for a mail channel that follows its user's account email
 * @property Carbon|null $verified_at
 * @property bool $enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read Collection<int, NotificationPreference> $preferences
 */
#[Fillable(['user_id', 'type', 'address', 'verified_at', 'enabled'])]
class NotificationChannel extends Model
{
    /** @use HasFactory<NotificationChannelFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /** @var array<string, mixed> */
    protected $attributes = [
        'enabled' => true,
    ];

    /**
     * Whether this channel is told about the event: it is enabled, and the event
     * is on for it (an event without a preference row is on).
     */
    public function wants(NotificationEvent $event): bool
    {
        if (! $this->enabled) {
            return false;
        }

        return $this->preferences->firstWhere('event', $event)->enabled ?? true;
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ChannelType::class,
            'address' => 'encrypted',
            'verified_at' => 'datetime',
            'enabled' => 'boolean',
        ];
    }
}
