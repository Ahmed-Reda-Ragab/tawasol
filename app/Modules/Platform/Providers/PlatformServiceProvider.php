<?php

declare(strict_types=1);

namespace App\Modules\Platform\Providers;

use App\Modules\Platform\Console\AnonymizeAbuseReportsCommand;
use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Platform\Contracts\BetaAccess;
use App\Modules\Platform\Contracts\ModerationQueue;
use App\Modules\Platform\Services\BetaGate;
use App\Modules\Platform\Services\DatabaseAuditLog;
use App\Modules\Platform\Services\EloquentModerationQueue;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Platform module: the staff back-office (P1-20), abuse reports (P1-21), the admin
 * audit log (plan §12.2), and the private beta (P2-16): invite codes, the waitlist,
 * in-app feedback and the beta emails.
 */
class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModerationQueue::class, EloquentModerationQueue::class);
        $this->app->singleton(BetaAccess::class, BetaGate::class);
        $this->app->singleton(AuditLog::class, DatabaseAuditLog::class);
    }

    /**
     * A visitor may send five reports an hour, and join the waitlist five times a minute.
     * An owner may send config beta.feedback_per_hour feedback messages an hour. The admin
     * navigation shows how many reports wait for review; the sign-up page asks the beta
     * what to show (BetaAccess::signUpPage). The personal data of closed reports is cleared
     * every day once it is old enough (Q7).
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([AnonymizeAbuseReportsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(AnonymizeAbuseReportsCommand::class)->dailyAt('03:30')->withoutOverlapping();
        });

        RateLimiter::for('abuse-reports', static fn (Request $request): Limit => Limit::perHour(5)
            ->by('abuse-reports:'.$request->ip()));

        RateLimiter::for('waitlist', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by('waitlist:'.$request->ip()));

        RateLimiter::for('feedback', static fn (Request $request): Limit => Limit::perHour(max(1, (int) config('beta.feedback_per_hour', 10)))
            ->by('feedback:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        ViewFactory::composer('partials.admin.sidebar', static function (View $view): void {
            $view->with('openAbuseReports', app(ModerationQueue::class)->openReports());
        });

        ViewFactory::composer('auth.register', static function (View $view): void {
            $view->with('beta', app(BetaAccess::class)->signUpPage(request()));
        });
    }
}
