<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Modules\Workspace\Contracts\BetaWorkspaces;
use App\Modules\Workspace\Models\Workspace;

/**
 * Sets workspaces.beta_joined_at once.
 */
final class EloquentBetaWorkspaces implements BetaWorkspaces
{
    public function enrol(string $workspaceId): void
    {
        Workspace::query()->whereKey($workspaceId)->whereNull('beta_joined_at')->update(['beta_joined_at' => now()]);
    }
}
