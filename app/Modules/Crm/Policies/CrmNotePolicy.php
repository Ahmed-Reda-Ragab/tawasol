<?php

declare(strict_types=1);

namespace App\Modules\Crm\Policies;

use App\Models\User;
use App\Modules\Crm\Models\CrmNote;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * Notes (P3-04): any member may write one on a contact or lead they can open
 * (the Lead and Contact policies' update), but only its author may change or
 * delete it. Another member's note is forbidden; another workspace's note is
 * not found.
 */
final class CrmNotePolicy extends WorkspaceRecordPolicy
{
    public function update(User $user, CrmNote $note): Response
    {
        return $this->byAuthor($user, $note);
    }

    public function delete(User $user, CrmNote $note): Response
    {
        return $this->byAuthor($user, $note);
    }

    private function byAuthor(User $user, CrmNote $note): Response
    {
        $inWorkspace = $this->inCurrentWorkspace($note);

        if ($inWorkspace->denied()) {
            return $inWorkspace;
        }

        return $note->isWrittenBy($user) ? Response::allow() : Response::deny(__('crm.notes.not_yours'));
    }
}
