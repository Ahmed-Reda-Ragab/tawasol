<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Actions;

use App\Models\User;
use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Workspace\Contracts\WorkspaceDeletions;
use App\Modules\Workspace\Mail\WorkspaceDeletionRequestedMail;
use App\Modules\Workspace\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * The owner asks to delete their workspace (P3-13). Its websites go offline at once
 * (ContentVersions answers null), and the scheduled purge deletes it after the grace
 * period. Audited and confirmed by email. Asking again changes nothing.
 */
final class RequestWorkspaceDeletion
{
    public function __construct(
        private readonly AuditLog $audit,
        private readonly WorkspaceDeletions $deletions,
    ) {}

    public function handle(Workspace $workspace, User $owner): CarbonImmutable
    {
        if ($workspace->isPendingDeletion() && $workspace->purge_after !== null) {
            return $workspace->purge_after->toImmutable();
        }

        $purgeAfter = CarbonImmutable::now()->addDays(WorkspaceDeletions::GRACE_DAYS);

        DB::transaction(function () use ($workspace, $owner, $purgeAfter): void {
            $workspace->forceFill([
                'deletion_requested_at' => now(),
                'deletion_requested_by' => $owner->id,
                'purge_after' => $purgeAfter,
            ])->save();

            $this->audit->record($owner->id, 'workspace.deletion_requested', AuditLog::WORKSPACE, $workspace->id, [
                'purge_after' => $purgeAfter->toIso8601ZuluString(),
            ]);
        });

        Mail::to($owner)->queue(new WorkspaceDeletionRequestedMail(
            workspaceName: $workspace->name,
            purgeAfter: $purgeAfter,
            deletesAccount: $this->deletions->deletesAccount($owner, $workspace->id),
            timezone: $owner->timezone ?? $workspace->timezone,
        ));

        return $purgeAfter;
    }
}
