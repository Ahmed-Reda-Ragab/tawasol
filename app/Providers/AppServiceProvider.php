<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Support\Operations\FailedJobAlert;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\RestoreWorkspaceFromContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request or queued job, never shared between them (plan §12.5).
        $this->app->scoped(CurrentWorkspace::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Page layouts live in resources/views/layouts and render as <x-layouts::app> (ADR-006).
        Blade::anonymousComponentPath(resource_path('views/layouts'), 'layouts');

        // Laravel's pagination views use physical CSS that breaks in RTL.
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');

        // Queued jobs run in the workspace they were dispatched from.
        Context::hydrated(new RestoreWorkspaceFromContext);

        // A job that ran out of tries is told to staff by email (config platform.support_email).
        Queue::failing(static fn (JobFailed $event) => app(FailedJobAlert::class)->send($event));

        // Tawasol staff only (php artisan staff:grant); the admin area also requires two-step verification.
        Gate::define('access-admin', static fn (User $user): bool => $user->is_staff);

        // Polymorphic columns (media.model_type…) store short aliases, never class names,
        // so moving a class does not orphan rows. Each module maps its own models.
        Relation::requireMorphMap();

        // Translated content falls back to the app fallback locale, then to any language
        // that has a value, so a dashboard list never shows a blank name (ADR-008).
        Translatable::fallback(fallbackAny: true);

        // Public pages (routes/web.php): a generous ceiling per IP, so one machine cannot hammer them (P4-13).
        RateLimiter::for('public-pages', static fn (Request $request): Limit => Limit::perMinute(max(1, (int) config('security.rate_limits.public_pages')))->by((string) $request->ip()));

        // One password policy for registration, reset and change (auth.password_hint says the same):
        // 8 to 128 characters, and in production none known from a data breach (security.passwords).
        Password::defaults(static function (): Password {
            $rule = Password::min(8)->max(128);

            return config('security.passwords.uncompromised') === true ? $rule->uncompromised() : $rule;
        });
    }
}
