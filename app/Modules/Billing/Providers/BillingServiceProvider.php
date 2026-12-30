<?php

declare(strict_types=1);

namespace App\Modules\Billing\Providers;

use App\Modules\Billing\Console\AdvanceSubscriptionsCommand;
use App\Modules\Billing\Console\MigrateBetaCommand;
use App\Modules\Billing\Console\SyncPlansCommand;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Contracts\PlanCredits;
use App\Modules\Billing\Contracts\Subscriptions;
use App\Modules\Billing\Services\BillingViews;
use App\Modules\Billing\Services\BillingWorkspaceExport;
use App\Modules\Billing\Services\EffectivePlans;
use App\Modules\Billing\Services\EloquentSubscriptions;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Billing\Services\PlanCreditLedger;
use App\Modules\Billing\Services\SubscriptionEntitlements;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Billing module (plan §9): plans, entitlements, subscriptions, payments and their gateways,
 * downgrades, the billing pages and the staff billing tools.
 */
class BillingServiceProvider extends ServiceProvider
{
    /**
     * Entitlements is one instance, so usage meters registered by other modules are kept; the
     * plans read and the plan resolution are per request or job.
     */
    public function register(): void
    {
        $this->app->singleton(Entitlements::class, SubscriptionEntitlements::class);
        $this->app->scoped(PlanCatalog::class);
        $this->app->scoped(EffectivePlans::class);
        $this->app->bind(Subscriptions::class, EloquentSubscriptions::class);
        $this->app->bind(PlanCredits::class, PlanCreditLedger::class);
        $this->app->tag([BillingWorkspaceExport::class], WorkspaceExportSection::TAG);
    }

    /**
     * The daily billing run, the webhook rate limit (per gateway and address), and what the
     * shell's billing banner, the usage card and the upgrade prompt need.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SyncPlansCommand::class, AdvanceSubscriptionsCommand::class, MigrateBetaCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(AdvanceSubscriptionsCommand::class)->dailyAt('02:00')->withoutOverlapping();
        });

        RateLimiter::for('billing-webhooks', static fn (Request $request): Limit => Limit::perMinute(max(1, (int) config('billing.webhooks_per_minute', 120)))
            ->by('billing-webhooks:'.$request->route('gateway').':'.$request->ip()));

        RateLimiter::for('billing-checkout', static fn (Request $request): Limit => Limit::perMinute(10)
            ->by('billing-checkout:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        ViewFactory::composer('partials.app.billing-banner', static function (View $view): void {
            $view->with('billingBanner', app(BillingViews::class)->banner());
        });

        ViewFactory::composer('components.billing.usage-card', static function (View $view): void {
            $view->with('usage', app(BillingViews::class)->usage());
        });

        ViewFactory::composer('components.billing.upgrade-prompt', static function (View $view): void {
            $view->with('prompts', app(BillingViews::class));
        });
    }
}
