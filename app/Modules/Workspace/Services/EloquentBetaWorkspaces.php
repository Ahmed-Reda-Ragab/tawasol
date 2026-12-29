<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Modules\Workspace\Contracts\BetaWorkspaces;
use App\Modules\Workspace\Models\Workspace;

/**
 * Sets workspaces.beta_joined_at once, and lists the workspaces that have it.
 */
final class EloquentBetaWorkspaces implements BetaWorkspaces
{
    public function enrol(string $workspaceId): void
    {
        Workspace::query()->whereKey($workspaceId)->whereNull('beta_joined_at')->update(['beta_joined_at' => now()]);
    }

    public function ids(): array
    {
        return Workspace::query()
            ->whereNotNull('beta_joined_at')
            ->whereNull('deletion_requested_at')
            ->orderBy('beta_joined_at')
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn (mixed $id): string => (string) $id)
            ->values()
            ->all();
    }
}
