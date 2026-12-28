<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

/**
 * Reads workspaces.content_version, the counter that moves whenever content published
 * websites show live changes (profile, services). Public page caches are keyed by it
 * (plan §5.9), so other modules read it here, not from the Workspace model.
 */
interface ContentVersions
{
    /**
     * The workspace's current content version, or null when the workspace does not
     * exist or was deleted.
     */
    public function of(string $workspaceId): ?int;
}
