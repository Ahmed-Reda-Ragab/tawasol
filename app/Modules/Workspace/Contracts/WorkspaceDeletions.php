<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Where a workspace stands with deletion (P3-13), for the account settings and the
 * dashboard banner. The owner asks with their password; the workspace's websites go
 * offline at once, and after GRACE_DAYS the scheduled purge deletes its files and
 * rows, and the owner's account when it was their last workspace. Until then the
 * owner can keep it.
 */
interface WorkspaceDeletions
{
    public const int GRACE_DAYS = 14;

    /**
     * When the scheduled purge may delete the workspace, or null when no deletion is pending.
     */
    public function purgeAfter(string $workspaceId): ?CarbonImmutable;

    /**
     * Whether deleting this workspace deletes the user's account too: it is the
     * only workspace they belong to or own.
     */
    public function deletesAccount(User $user, string $workspaceId): bool;
}
