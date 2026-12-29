<?php

declare(strict_types=1);

namespace App\Modules\Platform\Providers;

use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Platform\Contracts\ModerationQueue;
use App\Modules\Platform\Services\DatabaseAuditLog;
use App\Modules\Platform\Services\EloquentModerationQueue;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Platform module: the staff back-office (P1-20), abuse reports (P1-21) and the admin
 * audit log (plan §12.2).
 */
class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModerationQueue::class, EloquentModerationQueue::class);
        $this->app->singleton(AuditLog::class, DatabaseAuditLog::class);
    }

    /**
     * A visitor may send five reports an hour. The admin navigation shows how many
     * reports wait for review.
     */
    public function boot(): void
    {
        RateLimiter::for('abuse-reports', static fn (Request $request): Limit => Limit::perHour(5)
            ->by('abuse-reports:'.$request->ip()));

        ViewFactory::composer('partials.admin.sidebar', static function (View $view): void {
            $view->with('openAbuseReports', app(ModerationQueue::class)->openReports());
        });
    }
}
