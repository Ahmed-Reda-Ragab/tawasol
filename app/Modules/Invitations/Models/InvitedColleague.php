<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A workspace that signed up through another's link. It stands between two workspaces, so it
 * belongs to neither: every query names the side it asks about.
 *
 * @property string $id
 * @property string|null $inviter_workspace_id null once the inviter's workspace is deleted
 * @property string $joined_workspace_id
 * @property Carbon|null $rewarded_at when the colleague published their first website
 * @property Carbon|null $inviter_rewarded_at null when the inviter had reached the yearly limit
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['inviter_workspace_id', 'joined_workspace_id'])]
class InvitedColleague extends Model
{
    use HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rewarded_at' => 'datetime',
            'inviter_rewarded_at' => 'datetime',
        ];
    }
}
