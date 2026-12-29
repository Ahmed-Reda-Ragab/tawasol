<?php

declare(strict_types=1);

namespace App\Modules\Platform\Policies;

use App\Models\User;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * Every member may send feedback from inside their workspace (P2-16). Owners never read
 * it back; staff read it in the admin area, which has its own check.
 */
final class FeedbackPolicy extends WorkspaceRecordPolicy
{
    public function create(User $user): Response
    {
        return $this->withinWorkspace();
    }
}
