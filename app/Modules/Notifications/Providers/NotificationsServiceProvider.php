<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Providers;

use App\Modules\Notifications\Contracts\DeliveryHealth;
use App\Modules\Notifications\Services\EloquentDeliveryHealth;
use Illuminate\Support\ServiceProvider;

/**
 * Notifications module: channels, preferences and deliveries of owner alerts
 * (plan §8). Its listeners are discovered from Listeners/ (bootstrap/app.php).
 */
class NotificationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DeliveryHealth::class, EloquentDeliveryHealth::class);
    }
}
