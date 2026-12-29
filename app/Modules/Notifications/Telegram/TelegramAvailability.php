<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Telegram;

use App\Modules\Billing\Contracts\Entitlements;
use App\Support\Tenancy\WorkspaceContext;

/**
 * Whether a workspace may use Telegram: a bot is configured and its plan
 * includes notifications.telegram (every plan does today, plan §9.2).
 */
final readonly class TelegramAvailability
{
    public function __construct(
        private TelegramBot $bot,
        private Entitlements $entitlements,
    ) {}

    public function isAllowedIn(WorkspaceContext $workspace): bool
    {
        return $this->bot->isConfigured() && $this->entitlements->for($workspace)->allows('notifications.telegram');
    }
}
