<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Catalog\Contracts\StarterServices;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Services\CatalogWorkspaceExport;
use App\Modules\Catalog\Services\EloquentServiceCatalog;
use App\Modules\Catalog\Services\EloquentStarterServices;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Catalog module: the services a workspace offers (plan §7.1). Named Catalog to
 * avoid confusion with the Services/ layer folder inside every module.
 */
class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ServiceCatalog::class, EloquentServiceCatalog::class);
        $this->app->bind(StarterServices::class, EloquentStarterServices::class);
        $this->app->tag([CatalogWorkspaceExport::class], WorkspaceExportSection::TAG);
    }

    public function boot(): void
    {
        Relation::morphMap(['service' => Service::class]);
    }
}
