<?php

declare(strict_types=1);

use App\Modules\Notifications\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

/*
 * Webhooks from other services. bootstrap/app.php registers this file outside the "web"
 * group: no session, cookies or CSRF, so a call stores nothing. Each webhook checks its
 * own secret and has its own rate limit.
 */

// Notifications module (P1-16): Telegram bot updates, checked by the secret header.
Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->middleware('throttle:telegram-webhook')
    ->name('telegram.webhook');
