<?php

declare(strict_types=1);

namespace App\Modules\Sites\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Sites\Models\WebsiteVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One published version of a website (plan §5.8, P1-09): a snapshot of everything its
 * public page renders, so editing the draft never changes the live site. Written once
 * by PublishWebsite and never changed. The snapshot format is documented in SnapshotBuilder.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $website_id
 * @property int $number counts up per website from 1
 * @property array<string, mixed> $snapshot
 * @property string $content_hash SnapshotBuilder::hash() of the snapshot
 * @property int|null $published_by
 * @property Carbon $published_at
 * @property-read Website $website
 * @property-read User|null $publisher
 */
#[Fillable(['number', 'snapshot', 'content_hash', 'published_by', 'published_at'])]
class WebsiteVersion extends Model
{
    /** @use HasFactory<WebsiteVersionFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public $timestamps = false;

    /**
     * @return BelongsTo<Website, $this>
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'snapshot' => 'array',
            'published_by' => 'integer',
            'published_at' => 'datetime',
        ];
    }
}
