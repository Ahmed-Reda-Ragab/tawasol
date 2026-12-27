<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

use App\Models\User;
use App\Modules\Catalog\Models\Service;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

final class ServicePolicy extends WorkspaceRecordPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function create(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function view(User $user, Service $service): Response
    {
        return $this->inCurrentWorkspace($service);
    }

    public function update(User $user, Service $service): Response
    {
        return $this->inCurrentWorkspace($service);
    }

    public function delete(User $user, Service $service): Response
    {
        return $this->inCurrentWorkspace($service);
    }
}
