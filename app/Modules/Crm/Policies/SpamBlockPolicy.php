<?php

declare(strict_types=1);

namespace App\Modules\Crm\Policies;

use App\Models\User;
use App\Modules\Crm\Models\SpamBlock;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * The block list (P3-08): every member may block an email or an IP and unblock it;
 * another workspace's entry is not found.
 */
final class SpamBlockPolicy extends WorkspaceRecordPolicy
{
    public function create(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function delete(User $user, SpamBlock $spamBlock): Response
    {
        return $this->inCurrentWorkspace($spamBlock);
    }
}
