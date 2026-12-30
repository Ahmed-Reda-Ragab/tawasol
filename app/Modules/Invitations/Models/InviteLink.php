<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A workspace's one link for inviting colleagues, made the first time its owner opens the page.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['code'])]
class InviteLink extends Model
{
    use BelongsToWorkspace, HasUlids;
}
