<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Providers;

use App\Modules\Catalog\Models\Service;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Catalog module: the services a workspace offers (plan §7.1). Named Catalog to
 * avoid confusion with the Services/ layer folder inside every module.
 */
class CatalogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Relation::morphMap(['service' => Service::class]);
    }
}
