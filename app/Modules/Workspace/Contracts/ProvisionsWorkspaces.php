<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

use App\Models\User;
use App\Support\Tenancy\WorkspaceContext;

/**
 * Gives a new user their first workspace (plan §4.1: every account starts with one).
 */
interface ProvisionsWorkspaces
{
    /**
     * Create a workspace owned by the user, make them its owner member and open it for them.
     * Call it inside the transaction that creates the user, so neither exists without the other.
     */
    public function provisionFor(User $owner, string $name): WorkspaceContext;
}
