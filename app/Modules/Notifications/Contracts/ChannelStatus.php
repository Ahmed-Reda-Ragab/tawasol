<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Contracts;

/**
 * Which alert channels the current workspace has, for the dashboard's getting-started
 * checklist (P3-12). Read-only.
 */
interface ChannelStatus
{
    /**
     * Whether a Telegram chat is connected and still receives alerts.
     */
    public function hasTelegram(): bool;
}
