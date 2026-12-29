<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Contracts\ChannelStatus;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Models\NotificationChannel;

/**
 * Reads through the workspace scope. A disconnected or blocked chat is disabled, never
 * deleted, so only an enabled, verified channel counts.
 */
final class EloquentChannelStatus implements ChannelStatus
{
    public function hasTelegram(): bool
    {
        return NotificationChannel::query()
            ->where('type', ChannelType::Telegram)
            ->where('enabled', true)
            ->whereNotNull('verified_at')
            ->exists();
    }
}
