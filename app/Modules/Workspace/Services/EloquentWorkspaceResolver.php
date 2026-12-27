<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\WorkspaceContext;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Database\Eloquent\Builder;

/**
 * Answers the tenancy plumbing's questions from the workspaces tables.
 * A user gets the workspace they last chose while they still belong to it,
 * otherwise the oldest workspace they belong to. Deleted workspaces are never
 * returned (soft deletes).
 */
final class EloquentWorkspaceResolver implements WorkspaceResolver
{
    public function find(string $workspaceId): ?WorkspaceContext
    {
        return Workspace::query()->find($workspaceId)?->toContext();
    }

    public function forUser(User $user): ?WorkspaceContext
    {
        $memberOf = Workspace::query()->whereHas(
            'members',
            static fn (Builder $members): Builder => $members->where('user_id', $user->getKey()),
        );

        if ($user->current_workspace_id !== null) {
            $current = (clone $memberOf)->whereKey($user->current_workspace_id)->first();

            if ($current !== null) {
                return $current->toContext();
            }
        }

        return $memberOf->oldest()->first()?->toContext();
    }
}
