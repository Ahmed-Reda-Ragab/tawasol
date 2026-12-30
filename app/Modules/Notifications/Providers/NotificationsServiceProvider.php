<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Providers;

use App\Modules\Notifications\Console\SendWeeklySummariesCommand;
use App\Modules\Notifications\Console\TelegramPollCommand;
use App\Modules\Notifications\Console\TelegramSetWebhookCommand;
use App\Modules\Notifications\Contracts\ChannelStatus;
use App\Modules\Notifications\Contracts\DeliveryHealth;
use App\Modules\Notifications\Services\EloquentChannelStatus;
use App\Modules\Notifications\Services\EloquentDeliveryHealth;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Notifications module: channels, preferences and deliveries of owner alerts,
 * by email and Telegram (plan §8). Its listeners are discovered from
 * Listeners/ (bootstrap/app.php).
 */
class NotificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DeliveryHealth::class, EloquentDeliveryHealth::class);
        $this->app->singleton(ChannelStatus::class, EloquentChannelStatus::class);
    }

    public function boot(): void
    {
        // Telegram posts from a few addresses, so the webhook limit is per address and generous.
        RateLimiter::for('telegram-webhook', static fn (Request $request): Limit => Limit::perMinute(300)
            ->by((string) $request->ip()));
        RateLimiter::for('telegram-link', static fn (Request $request): Limit => Limit::perMinute(10)
            ->by((string) $request->user()?->getAuthIdentifier()));
        RateLimiter::for('telegram-test', static fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) $request->user()?->getAuthIdentifier()));

        if ($this->app->runningInConsole()) {
            $this->commands([
                TelegramPollCommand::class,
                TelegramSetWebhookCommand::class,
                SendWeeklySummariesCommand::class,
            ]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(SendWeeklySummariesCommand::class)->hourly()->withoutOverlapping();
        });
    }
}
