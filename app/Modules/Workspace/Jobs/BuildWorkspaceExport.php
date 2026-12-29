<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Jobs;

use App\Models\User;
use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Workspace\Mail\WorkspaceExportReadyMail;
use App\Modules\Workspace\Services\WorkspaceExports;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Builds the workspace export the owner asked for (P3-13) into a private zip,
 * records it in the audit log and emails the owner a signed link to it. Runs in
 * the workspace it was dispatched from and carries only the owner's id; does
 * nothing when the owner was deleted meanwhile.
 */
final class BuildWorkspaceExport implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(public readonly int $userId) {}

    public function handle(CurrentWorkspace $current, WorkspaceExports $exports, AuditLog $audit): void
    {
        $owner = User::query()->find($this->userId);

        if ($owner === null) {
            return;
        }

        $workspace = $current->require();
        $export = $exports->build($workspace);

        $audit->record($owner->id, 'workspace.exported', AuditLog::WORKSPACE, $workspace->id, ['files' => $export['files']]);

        Mail::to($owner)->send(new WorkspaceExportReadyMail(
            workspaceName: $workspace->name,
            downloadUrl: $exports->url($export['token']),
            expiresAt: $exports->expiresAt(),
            timezone: $owner->timezone ?? $workspace->timezone,
        ));
    }
}
