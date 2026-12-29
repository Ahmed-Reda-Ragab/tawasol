<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Actions;

use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Workspace\Contracts\WorkspaceDeletions;
use App\Modules\Workspace\Events\WorkspacePurging;
use App\Modules\Workspace\Mail\WorkspacePurgedMail;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Deletes a workspace whose grace period is over (P3-13). First its files
 * (WorkspacePurging listeners), then its rows: every workspace table cascades from
 * workspaces. When it was the owner's last workspace, their account goes too, with
 * their sessions and password reset tokens. The audit row keeps no personal data:
 * no actor, the workspace id, and whether the account was deleted. The former owner
 * is emailed once it is done.
 */
final class PurgeWorkspace
{
    public function __construct(
        private readonly AuditLog $audit,
        private readonly WorkspaceDeletions $deletions,
    ) {}

    public function handle(Workspace $workspace): void
    {
        $workspaceId = $workspace->id;
        $workspaceName = $workspace->name;
        $owner = $workspace->owner;
        $email = $owner->email;
        $locale = $owner->preferredLocale() ?? $workspace->default_locale;

        WorkspacePurging::dispatch($workspaceId);

        $accountDeleted = DB::transaction(function () use ($workspace, $workspaceId, $owner): bool {
            $deletesAccount = $this->deletions->deletesAccount($owner, $workspaceId);

            $workspace->forceDelete();

            if ($deletesAccount) {
                DB::table('sessions')->where('user_id', $owner->id)->delete();
                DB::table('password_reset_tokens')->where('email', $owner->email)->delete();
                $owner->delete();
            }

            $this->audit->record(null, 'workspace.purged', AuditLog::WORKSPACE, $workspaceId, [
                'account_deleted' => $deletesAccount,
            ]);

            return $deletesAccount;
        });

        Mail::to($email)->locale($locale)->queue(new WorkspacePurgedMail($workspaceName, $accountDeleted));
    }
}
