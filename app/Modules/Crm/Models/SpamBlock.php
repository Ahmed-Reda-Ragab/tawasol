<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Crm\Enums\SpamBlockType;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Crm\Models\SpamBlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry of the workspace's block list (P3-08): submissions from this email, or
 * from this IP address, go straight to the spam folder. An email is kept trimmed and
 * lowercased; an IP address only as the hash the intake stores.
 *
 * @property string $id
 * @property string $workspace_id
 * @property SpamBlockType $type
 * @property string $value the normalized email, or the IP hash
 * @property int|null $created_by the member who added it
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 */
#[Fillable(['type', 'value', 'created_by'])]
class SpamBlock extends Model
{
    /** @use HasFactory<SpamBlockFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /**
     * An email the way the block list and the contacts compare it.
     */
    public static function normalizeEmail(?string $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));

        return $email === '' ? null : $email;
    }

    /**
     * Whether the workspace blocks this normalized email or IP hash.
     */
    public static function blocks(SpamBlockType $type, ?string $value): bool
    {
        return $value !== null && $value !== '' && self::query()->where('type', $type)->where('value', $value)->exists();
    }

    /**
     * How the entry is shown: the email, or the start of the IP hash.
     */
    public function displayValue(): string
    {
        return $this->type === SpamBlockType::Ip ? mb_substr($this->value, 0, 12).'…' : $this->value;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => SpamBlockType::class,
        ];
    }
}
