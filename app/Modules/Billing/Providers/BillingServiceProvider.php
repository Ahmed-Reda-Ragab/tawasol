<?php

declare(strict_types=1);

namespace App\Modules\Billing\Providers;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Services\ConfigEntitlements;
use Illuminate\Support\ServiceProvider;

/**
 * Billing module: plans and entitlements now (P0-12); subscriptions and
 * payments in Phase 4.
 */
class BillingServiceProvider extends ServiceProvider
{
    /**
     * One instance, so usage meters registered by other modules are kept.
     */
    public function register(): void
    {
        $this->app->singleton(Entitlements::class, ConfigEntitlements::class);
    }
}
