<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

/**
 * Read-only view of all workspaces for Tawasol staff (admin area, P0-14).
 * Never use it in owner-facing code: it ignores workspace boundaries.
 */
interface WorkspaceDirectory
{
    /**
     * Workspaces that are not deleted.
     */
    public function count(): int;
}
