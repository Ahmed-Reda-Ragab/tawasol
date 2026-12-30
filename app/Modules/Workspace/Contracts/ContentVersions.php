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
     * exist, was deleted, or its owner asked to delete it (P3-13): public websites
     * treat null as "this workspace is gone" and go offline.
     */
    public function of(string $workspaceId): ?int;

    /**
     * The same for several workspaces at once; those that are gone are left out.
     *
     * @param  list<string>  $workspaceIds
     * @return array<string, int> workspace id => content version
     */
    public function ofMany(array $workspaceIds): array;
}
