<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Contracts;

use App\Models\User;

/**
 * An owner's link for colleagues, as the home page and sign-up use it.
 */
interface ColleagueInvitations
{
    /**
     * The name of the owner whose link has this code, or null when nobody's does.
     */
    public function inviterName(string $code): ?string;

    /**
     * Remembers that the new workspace came through the link. An unknown code, or someone
     * inviting themselves under a variant of their own email, is ignored. Call it inside the
     * transaction that creates the account.
     */
    public function recordJoin(string $code, User $user, string $workspaceId): void;
}
