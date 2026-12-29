<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

use App\Models\User;

/**
 * Who owns a workspace, for modules that act on the owner's behalf
 * (Notifications sends the owner their alerts).
 */
interface WorkspaceOwners
{
    /**
     * The owner of the workspace, or null when the workspace does not exist (or was deleted).
     */
    public function ownerOf(string $workspaceId): ?User;
}
