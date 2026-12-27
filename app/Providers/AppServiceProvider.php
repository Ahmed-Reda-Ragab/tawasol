<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\RestoreWorkspaceFromContext;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Gate;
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

        // Tawasol staff only (php artisan staff:grant); the admin area also requires two-step verification.
        Gate::define('access-admin', static fn (User $user): bool => $user->is_staff);

        // Polymorphic columns (media.model_type…) store short aliases, never class names,
        // so moving a class does not orphan rows. Each module maps its own models.
        Relation::requireMorphMap();

        // Translated content falls back to the app fallback locale, then to any language
        // that has a value, so a dashboard list never shows a blank name (ADR-008).
        Translatable::fallback(fallbackAny: true);

        // One password policy for registration, reset and change (auth.password_hint says the same).
        Password::defaults(static fn (): Password => Password::min(8)->max(255));
    }
}
