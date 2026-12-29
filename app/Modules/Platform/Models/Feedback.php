<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Models\User;
use App\Modules\Platform\Enums\FeedbackCategory;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Platform\Models\FeedbackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A message an owner sent with the in-app feedback button (P2-16): its category, the text
 * and the dashboard page they were on. It belongs to their workspace; staff read every
 * workspace's in /admin/feedback (withoutWorkspaceScope).
 *
 * @property string $id
 * @property string $workspace_id
 * @property int|null $user_id
 * @property FeedbackCategory $category
 * @property string $message
 * @property string|null $url
 * @property string $locale
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'category', 'message', 'url', 'locale'])]
class Feedback extends Model
{
    /** @use HasFactory<FeedbackFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    protected $table = 'feedback';

    /**
     * Who sent it; null when their account was deleted since.
     *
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
            'category' => FeedbackCategory::class,
        ];
    }
}
