<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Models\User;
use App\Modules\Platform\Enums\AbuseReason;
use App\Modules\Platform\Enums\AbuseReportStatus;
use Database\Factories\Modules\Platform\Models\AbuseReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A visitor's report about a public website (P1-21, plan §13), for staff review.
 * Platform data: it belongs to no workspace, and owners never see it.
 *
 * @property string $id
 * @property string|null $website_id
 * @property string $website_slug
 * @property AbuseReason $reason
 * @property string|null $details
 * @property string|null $reporter_email
 * @property string|null $ip_hash
 * @property AbuseReportStatus $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $reviewer
 */
#[Fillable(['website_id', 'website_slug', 'reason', 'details', 'reporter_email', 'ip_hash'])]
class AbuseReport extends Model
{
    /** @use HasFactory<AbuseReportFactory> */
    use HasFactory, HasUlids;

    /**
     * Same as the column default, so a new model answers before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'open',
    ];

    /**
     * The staff member who last changed its status.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => AbuseReason::class,
            'status' => AbuseReportStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }
}
