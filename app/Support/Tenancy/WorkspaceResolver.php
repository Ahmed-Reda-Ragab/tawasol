<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\User;

/**
 * Looks up workspaces for the tenancy plumbing. Implemented by the Workspace
 * module, so App\Support never depends on a module (ADR-006).
 */
interface WorkspaceResolver
{
    /**
     * The workspace with this id, or null when it does not exist (or was deleted).
     */
    public function find(string $workspaceId): ?WorkspaceContext;

    /**
     * The workspace the user's dashboard should open on: their saved current
     * workspace if they are still a member, otherwise their first membership.
     * Null when the user belongs to no workspace.
     */
    public function forUser(User $user): ?WorkspaceContext;
}
