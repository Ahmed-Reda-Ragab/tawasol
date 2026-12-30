<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Providers;

use App\Modules\Workspace\Actions\ProvisionWorkspace;
use App\Modules\Workspace\Console\PruneWorkspaceExportsCommand;
use App\Modules\Workspace\Console\PurgeWorkspacesCommand;
use App\Modules\Workspace\Console\RemoveDemoAccountsCommand;
use App\Modules\Workspace\Contracts\BetaWorkspaces;
use App\Modules\Workspace\Contracts\ContentVersions;
use App\Modules\Workspace\Contracts\ProvisionsWorkspaces;
use App\Modules\Workspace\Contracts\WorkspaceDeletions;
use App\Modules\Workspace\Contracts\WorkspaceDirectory;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Modules\Workspace\Services\EloquentBetaWorkspaces;
use App\Modules\Workspace\Services\EloquentContentVersions;
use App\Modules\Workspace\Services\EloquentWorkspaceDeletions;
use App\Modules\Workspace\Services\EloquentWorkspaceDirectory;
use App\Modules\Workspace\Services\EloquentWorkspaceOwners;
use App\Modules\Workspace\Services\EloquentWorkspaceResolver;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFactory;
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
        $this->app->singleton(WorkspaceDeletions::class, EloquentWorkspaceDeletions::class);
    }

    /**
     * A workspace export reads every row of the workspace, so a workspace may ask
     * for a few an hour; expired export zips are deleted every day, and so are the
     * workspaces whose deletion grace period is over. Every dashboard page gets the
     * date a pending deletion ends, for its banner.
     */
    public function boot(): void
    {
        RateLimiter::for('workspace-exports', static fn (Request $request): Limit => Limit::perHour(3)
            ->by(app(CurrentWorkspace::class)->get()->id ?? (string) $request->user()?->getAuthIdentifier()));

        if ($this->app->runningInConsole()) {
            $this->commands([PruneWorkspaceExportsCommand::class, PurgeWorkspacesCommand::class, RemoveDemoAccountsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(PruneWorkspaceExportsCommand::class)->daily()->withoutOverlapping();
            $schedule->command(PurgeWorkspacesCommand::class)->dailyAt('03:00')->withoutOverlapping();
        });

        ViewFactory::composer('partials.app.deletion-banner', static function (View $view): void {
            $current = app(CurrentWorkspace::class);

            $view->with('workspacePurgeAfter', $current->has() ? app(WorkspaceDeletions::class)->purgeAfter($current->id()) : null);
        });
    }
}
