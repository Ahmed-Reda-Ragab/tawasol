<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tenancy;

use App\Models\User;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * Test policy: a module policy written the documented way.
 */
final class NotePolicy extends WorkspaceRecordPolicy
{
    public function create(User $user): Response
    {
        return $this->withinWorkspace();
    }

    public function view(User $user, Note $note): Response
    {
        return $this->inCurrentWorkspace($note);
    }
}
