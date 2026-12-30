<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Models\User;
use App\Modules\Platform\Enums\WaitlistStatus;
use Database\Factories\Modules\Platform\Models\WaitlistEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Someone waiting for the private beta (P2-16, waitlist mode): one entry per email, in the
 * language they asked in. Staff approval makes a single-use invite and emails its link
 * (ApproveWaitlistEntry). Platform data: it belongs to no workspace.
 *
 * @property string $id
 * @property string $email
 * @property string $name
 * @property string $profession
 * @property string $locale
 * @property string|null $colleague_code the colleague's invite link they came through (Invitations module)
 * @property WaitlistStatus $status
 * @property string|null $invite_id
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read BetaInvite|null $invite
 * @property-read User|null $approver
 */
#[Fillable(['email', 'name', 'profession', 'locale', 'colleague_code'])]
class WaitlistEntry extends Model
{
    /** @use HasFactory<WaitlistEntryFactory> */
    use HasFactory, HasUlids;

    /**
     * Same as the column default, so a new model answers before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'waiting',
    ];

    /**
     * The single-use invite its approval made.
     *
     * @return BelongsTo<BetaInvite, $this>
     */
    public function invite(): BelongsTo
    {
        return $this->belongsTo(BetaInvite::class, 'invite_id');
    }

    /**
     * The staff member who approved it last.
     *
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => WaitlistStatus::class,
            'approved_at' => 'datetime',
        ];
    }
}
