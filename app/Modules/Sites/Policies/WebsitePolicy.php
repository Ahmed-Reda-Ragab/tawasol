<?php

declare(strict_types=1);

namespace App\Modules\Sites\Policies;

use App\Models\User;
use App\Modules\Sites\Models\Website;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * Pages and sections are authorized through their website.
 */
final class WebsitePolicy extends WorkspaceRecordPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function create(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function view(User $user, Website $website): Response
    {
        return $this->inCurrentWorkspace($website);
    }

    public function update(User $user, Website $website): Response
    {
        return $this->inCurrentWorkspace($website);
    }

    public function delete(User $user, Website $website): Response
    {
        return $this->inCurrentWorkspace($website);
    }
}
