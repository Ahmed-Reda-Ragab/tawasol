<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Models\User;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Modules\Workspace\Models\Workspace;

final class EloquentWorkspaceOwners implements WorkspaceOwners
{
    public function ownerOf(string $workspaceId): ?User
    {
        return Workspace::query()->with('owner')->find($workspaceId)?->owner;
    }
}
