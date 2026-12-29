<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Providers;

use App\Modules\Workspace\Actions\ProvisionWorkspace;
use App\Modules\Workspace\Contracts\BetaWorkspaces;
use App\Modules\Workspace\Contracts\ContentVersions;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Contracts\WorkspaceDirectory;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Modules\Workspace\Services\EloquentBetaWorkspaces;
use App\Modules\Workspace\Services\EloquentContentVersions;
use App\Modules\Workspace\Services\EloquentWorkspaceDirectory;
use App\Modules\Workspace\Services\EloquentWorkspaceOwners;
use App\Modules\Workspace\Services\EloquentWorkspaceResolver;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Support\ServiceProvider;

/**
 * Workspace module: workspaces, members and the current-workspace context.
 *
 * Bind the module's public Contracts to their implementations in register().
 */
class WorkspaceServiceProvider extends ServiceProvider
{
    /**
     * Register the module's container bindings.
     */
    public function register(): void
    {
        $this->app->singleton(WorkspaceResolver::class, EloquentWorkspaceResolver::class);
        $this->app->singleton(ProvisionsWorkspaces::class, ProvisionWorkspace::class);
        $this->app->singleton(WorkspaceDirectory::class, EloquentWorkspaceDirectory::class);
        $this->app->singleton(ContentVersions::class, EloquentContentVersions::class);
        $this->app->singleton(WorkspaceOwners::class, EloquentWorkspaceOwners::class);
        $this->app->singleton(BetaWorkspaces::class, EloquentBetaWorkspaces::class);
    }
}
