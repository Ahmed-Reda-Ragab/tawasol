<?php

declare(strict_types=1);

namespace App\Modules\Crm\Policies;

use App\Models\User;
use App\Modules\Crm\Models\FormSubmission;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * The spam folder (P3-08): every member may list the held submissions, release one
 * ("Not spam") or delete it; another workspace's submission is not found.
 */
final class FormSubmissionPolicy extends WorkspaceRecordPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function update(User $user, FormSubmission $submission): Response
    {
        return $this->inCurrentWorkspace($submission);
    }

    public function delete(User $user, FormSubmission $submission): Response
    {
        return $this->inCurrentWorkspace($submission);
    }
}
