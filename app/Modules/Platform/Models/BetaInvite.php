<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\Modules\Platform\Models\BetaInviteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * An invite code for the private beta (P2-16): up to max_uses sign-ups, until expires_at
 * (none: no end). Codes are stored upper case (InviteCodes::normalize). Sign-up counts a
 * use in the transaction that creates the account (BetaGate::admit), so used_count never
 * passes max_uses. Platform data: it belongs to no workspace, and owners never see it.
 *
 * @property string $id
 * @property string $code
 * @property int $max_uses
 * @property int $used_count
 * @property Carbon|null $expires_at
 * @property string|null $note
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 * @property-read WaitlistEntry|null $waitlistEntry
 */
#[Fillable(['code', 'max_uses', 'expires_at', 'note'])]
class BetaInvite extends Model
{
    /** @use HasFactory<BetaInviteFactory> */
    use HasFactory, HasUlids;

    /**
     * Same as the column defaults, so a new model answers before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'max_uses' => 1,
        'used_count' => 0,
    ];

    public function isExpired(?CarbonInterface $at = null): bool
    {
        return $this->expires_at !== null && $this->expires_at->lessThanOrEqualTo($at ?? now());
    }

    public function isExhausted(): bool
    {
        return $this->used_count >= $this->max_uses;
    }

    /**
     * Whether a sign-up may use it now.
     */
    public function isUsable(): bool
    {
        return ! $this->isExpired() && ! $this->isExhausted();
    }

    public function remainingUses(): int
    {
        return max(0, $this->max_uses - $this->used_count);
    }

    /**
     * The staff member who created it; null for one a waitlist approval made, or when they left.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The waitlist entry it was made for, if any.
     *
     * @return HasOne<WaitlistEntry, $this>
     */
    public function waitlistEntry(): HasOne
    {
        return $this->hasOne(WaitlistEntry::class, 'invite_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
