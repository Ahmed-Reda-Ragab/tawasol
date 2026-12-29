<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Models;

use App\Enums\Locale;
use App\Models\User;
use App\Support\Tenancy\WorkspaceContext;
use Database\Factories\Modules\Workspace\Models\WorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * The business container: websites, CRM, services and settings all belong to one (plan §4.1).
 * beta_joined_at marks one created through the private beta (P2-16, BetaWorkspaces).
 *
 * @property string $id
 * @property int $owner_id
 * @property string $name
 * @property string $default_locale
 * @property string $timezone
 * @property string $country
 * @property string $currency
 * @property array<string, mixed>|null $settings
 * @property int $content_version
 * @property Carbon|null $beta_joined_at
 * @property Carbon|null $deletion_requested_at when the owner asked to delete it (P3-13)
 * @property int|null $deletion_requested_by
 * @property Carbon|null $purge_after when the grace period ends and the purge may delete it
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User $owner
 * @property-read Collection<int, WorkspaceMember> $members
 */
#[Fillable(['name', 'default_locale', 'timezone', 'country', 'currency', 'settings'])]
class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<WorkspaceMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(WorkspaceMember::class);
    }

    /**
     * Whether the user may enter this workspace.
     */
    public function hasMember(User $user): bool
    {
        return $this->members()->where('user_id', $user->getKey())->exists();
    }

    /**
     * Whether the owner asked to delete it and the grace period is running: its
     * websites are offline and the scheduled purge deletes it after purge_after.
     */
    public function isPendingDeletion(): bool
    {
        return $this->deletion_requested_at !== null;
    }

    /**
     * The view of this workspace the rest of the app works with (CurrentWorkspace).
     */
    public function toContext(): WorkspaceContext
    {
        return new WorkspaceContext(
            id: $this->id,
            name: $this->name,
            defaultLocale: Locale::tryFrom($this->default_locale) ?? Locale::default(),
            timezone: $this->timezone,
            country: $this->country,
            currency: $this->currency,
            beta: $this->beta_joined_at !== null,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'content_version' => 'integer',
            'beta_joined_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'deletion_requested_by' => 'integer',
            'purge_after' => 'datetime',
        ];
    }
}
