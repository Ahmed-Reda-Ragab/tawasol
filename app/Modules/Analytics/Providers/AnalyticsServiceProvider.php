<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Providers;

use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Contracts\SiteVisits;
use App\Modules\Analytics\Services\DatabaseProductEvents;
use App\Modules\Analytics\Services\DatabaseSiteVisits;
use Illuminate\Support\ServiceProvider;

/**
 * Analytics module: internal product events (P1-19) and the daily visits of published
 * websites (P3-11). Its listeners are discovered from Listeners/ (bootstrap/app.php).
 */
class AnalyticsServiceProvider extends ServiceProvider
{
    /**
     * Scoped like CurrentWorkspace, which the recorder reads.
     */
    public function register(): void
    {
        $this->app->scoped(ProductEvents::class, DatabaseProductEvents::class);
        $this->app->singleton(SiteVisits::class, DatabaseSiteVisits::class);
    }
}
