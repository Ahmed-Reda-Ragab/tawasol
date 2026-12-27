<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Log\Context\Repository;

/**
 * Runs a queued job in the workspace it was dispatched from (plan §12.5).
 *
 * CurrentWorkspace keeps its id in hidden Context, which Laravel copies into
 * every job payload and restores before the job runs. This listener (on
 * Context::hydrated, AppServiceProvider) reopens that workspace, so no job has
 * to opt in. A job dispatched outside a workspace, or whose workspace was
 * deleted meanwhile, runs with none, and workspace-owned data throws.
 */
final class RestoreWorkspaceFromContext
{
    public function __invoke(Repository $context): void
    {
        $current = app(CurrentWorkspace::class);
        $workspaceId = $context->getHidden(CurrentWorkspace::CONTEXT_KEY);
        $workspace = is_string($workspaceId) ? app(WorkspaceResolver::class)->find($workspaceId) : null;

        if ($workspace === null) {
            $current->forget();

            return;
        }

        $current->set($workspace);
    }
}
