<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Actions;

use App\Models\User;
use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Support\Facades\DB;

/**
 * The owner keeps the workspace during the grace period (P3-13): the deletion is
 * called off and its published websites are back online at once. Audited.
 */
final class CancelWorkspaceDeletion
{
    public function __construct(private readonly AuditLog $audit) {}

    public function handle(Workspace $workspace, User $owner): void
    {
        if (! $workspace->isPendingDeletion()) {
            return;
        }

        DB::transaction(function () use ($workspace, $owner): void {
            $workspace->forceFill([
                'deletion_requested_at' => null,
                'deletion_requested_by' => null,
                'purge_after' => null,
            ])->save();

            $this->audit->record($owner->id, 'workspace.deletion_cancelled', AuditLog::WORKSPACE, $workspace->id);
        });
    }
}
