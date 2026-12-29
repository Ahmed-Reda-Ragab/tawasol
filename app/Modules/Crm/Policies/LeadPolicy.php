<?php

declare(strict_types=1);

namespace App\Modules\Crm\Policies;

use App\Models\User;
use App\Modules\Crm\Models\Lead;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * The leads inbox (P1-13): every member may list, add, open and move the
 * workspace's leads; another workspace's lead is not found.
 */
final class LeadPolicy extends WorkspaceRecordPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    /**
     * Adding a lead by hand (P3-06).
     */
    public function create(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function view(User $user, Lead $lead): Response
    {
        return $this->inCurrentWorkspace($lead);
    }

    public function update(User $user, Lead $lead): Response
    {
        return $this->inCurrentWorkspace($lead);
    }
}
