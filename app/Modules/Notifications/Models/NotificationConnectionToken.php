<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Notifications\Models\NotificationConnectionTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A one-time Telegram connection token (P1-16, plan §8.4). The token itself
 * is shown once, inside the deep link; only its SHA-256 hash is kept. It
 * expires after 15 minutes and is consumed by the first /start that uses it.
 *
 * @property string $id
 * @property string $workspace_id
 * @property int $user_id the member who asked for it, who gets the channel
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $consumed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
#[Fillable(['user_id', 'token_hash', 'expires_at', 'consumed_at'])]
class NotificationConnectionToken extends Model
{
    /** @use HasFactory<NotificationConnectionTokenFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public const int TTL_MINUTES = 15;

    /**
     * The stored form of a token.
     */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Whether a /start may still use it: not consumed and not expired.
     */
    public function isUsable(): bool
    {
        return $this->consumed_at === null && $this->expires_at->isFuture();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
