<?php

declare(strict_types=1);

namespace App\Modules\Profile\Policies;

use App\Models\User;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * The abilities on an item of a profile list (experience, education, skills, projects,
 * certifications). Every member may manage their workspace's items; another
 * workspace's item is a 404.
 */
abstract class ProfileItemPolicy extends WorkspaceRecordPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function create(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function view(User $user, Model $item): Response
    {
        return $this->inCurrentWorkspace($item);
    }

    public function update(User $user, Model $item): Response
    {
        return $this->inCurrentWorkspace($item);
    }

    public function delete(User $user, Model $item): Response
    {
        return $this->inCurrentWorkspace($item);
    }
}
