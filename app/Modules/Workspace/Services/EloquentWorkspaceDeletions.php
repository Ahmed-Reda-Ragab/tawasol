<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Models\User;
use App\Modules\Workspace\Contracts\WorkspaceDeletions;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Models\WorkspaceMember;
use Carbon\CarbonImmutable;

final class EloquentWorkspaceDeletions implements WorkspaceDeletions
{
    public function purgeAfter(string $workspaceId): ?CarbonImmutable
    {
        return Workspace::query()->whereKey($workspaceId)->first(['id', 'purge_after'])?->purge_after?->toImmutable();
    }

    public function deletesAccount(User $user, string $workspaceId): bool
    {
        $memberElsewhere = WorkspaceMember::query()
            ->where('user_id', $user->id)
            ->where('workspace_id', '!=', $workspaceId)
            ->exists();

        $ownsAnother = Workspace::withTrashed()
            ->where('owner_id', $user->id)
            ->whereKeyNot($workspaceId)
            ->exists();

        return ! $memberElsewhere && ! $ownsAnother;
    }
}
