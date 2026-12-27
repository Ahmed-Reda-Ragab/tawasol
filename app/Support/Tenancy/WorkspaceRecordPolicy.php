<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Base for the policies of workspace-owned models (plan §12.5).
 *
 * Records normally reach a policy through the workspace scope already; this
 * is the second lock, for records loaded without it (withoutWorkspaceScope,
 * jobs, admin code). A record of another workspace is reported as not found,
 * never as forbidden, so its existence is not revealed. Roles arrive with team
 * members (Phase 3); until then every member may act on their workspace's data.
 *
 *     final class LeadPolicy extends WorkspaceRecordPolicy
 *     {
 *         public function view(User $user, Lead $lead): Response
 *         {
 *             return $this->inCurrentWorkspace($lead);
 *         }
 *     }
 */
abstract class WorkspaceRecordPolicy
{
    /**
     * For abilities without a record (viewAny, create): allowed inside a workspace.
     */
    protected function withinWorkspace(): Response
    {
        return app(CurrentWorkspace::class)->has() ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * For abilities on a record: allowed when it belongs to the current workspace.
     */
    protected function inCurrentWorkspace(Model $record): Response
    {
        $current = app(CurrentWorkspace::class)->get();

        return $current !== null && $record->getAttribute('workspace_id') === $current->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
