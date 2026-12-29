<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

/**
 * Marks workspaces as part of the private beta (P2-16). Sign-up calls it, inside the
 * transaction that creates the account, when the owner came in with an invite. The mark
 * then reaches the rest of the app as WorkspaceContext::$beta.
 */
interface BetaWorkspaces
{
    /**
     * Flag the workspace as a beta workspace; a workspace already flagged keeps its date.
     */
    public function enrol(string $workspaceId): void;
}
