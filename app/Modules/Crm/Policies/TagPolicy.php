<?php

declare(strict_types=1);

namespace App\Modules\Crm\Policies;

use App\Models\User;
use App\Modules\Crm\Models\Tag;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * The workspace's tags (P3-07): every member may list, create, rename and
 * delete them; another workspace's tag is not found.
 */
final class TagPolicy extends WorkspaceRecordPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function create(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function update(User $user, Tag $tag): Response
    {
        return $this->inCurrentWorkspace($tag);
    }

    public function delete(User $user, Tag $tag): Response
    {
        return $this->inCurrentWorkspace($tag);
    }
}
