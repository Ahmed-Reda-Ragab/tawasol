<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Console;

use App\Modules\Workspace\Services\WorkspaceExports;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Deletes the workspace export zips whose download links have expired (P3-13),
 * so personal data does not linger on the disk. Runs every day (WorkspaceServiceProvider).
 */
#[Signature('workspaces:prune-exports')]
#[Description('Delete the workspace export zips whose download links have expired')]
class PruneWorkspaceExportsCommand extends Command
{
    public function handle(WorkspaceExports $exports): int
    {
        $this->info(sprintf('Deleted %d expired workspace export(s).', $exports->prune()));

        return self::SUCCESS;
    }
}
