<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Console;

use App\Modules\Workspace\Actions\PurgeWorkspace;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Purges the workspaces whose deletion grace period is over (P3-13): their files,
 * their rows, and the owner's account with their last workspace. Runs every day
 * (WorkspaceServiceProvider). One workspace failing is reported and tried again the
 * next day; the others go on.
 */
#[Signature('workspaces:purge')]
#[Description('Delete the workspaces whose deletion grace period is over')]
class PurgeWorkspacesCommand extends Command
{
    public function handle(PurgeWorkspace $purge): int
    {
        $purged = 0;
        $failed = 0;

        $due = Workspace::withTrashed()
            ->whereNotNull('deletion_requested_at')
            ->where('purge_after', '<=', now())
            ->orderBy('purge_after')
            ->get();

        foreach ($due as $workspace) {
            try {
                $purge->handle($workspace);
                $purged++;
            } catch (Throwable $exception) {
                report($exception);
                $this->error(sprintf('Could not purge workspace %s: %s', $workspace->id, $exception->getMessage()));
                $failed++;
            }
        }

        $this->info(sprintf('Purged %d workspace(s).', $purged));

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
