<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Listeners;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Workspace\Models\Workspace;

/**
 * Counts up workspaces.content_version whenever content that published websites
 * show live changes (profile now, services catalog next). Public page caches are
 * keyed by it, so they refresh without manual purges (plan §5.9).
 */
final class BumpContentVersion
{
    public function handleProfileUpdated(ProfileUpdated $event): void
    {
        $this->bump($event->workspaceId);
    }

    private function bump(string $workspaceId): void
    {
        Workspace::query()->whereKey($workspaceId)->increment('content_version');
    }
}
