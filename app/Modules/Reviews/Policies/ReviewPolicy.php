<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Policies;

use App\Models\User;
use App\Modules\Reviews\Models\Review;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * Every member may see, publish and hide the workspace's reviews; nobody may edit one.
 */
final class ReviewPolicy extends WorkspaceRecordPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function update(User $user, Review $review): Response
    {
        return $this->inCurrentWorkspace($review);
    }
}
