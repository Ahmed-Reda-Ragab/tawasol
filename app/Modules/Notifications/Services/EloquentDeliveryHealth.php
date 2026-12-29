<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Notifications\Contracts\DeliveryHealth;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Models\NotificationDelivery;
use DateTimeInterface;

/**
 * Reads across workspaces on purpose: platform figures, not owner data.
 */
final class EloquentDeliveryHealth implements DeliveryHealth
{
    public function failedSince(DateTimeInterface $since): int
    {
        return NotificationDelivery::withoutWorkspaceScope()
            ->where('status', DeliveryStatus::Failed)
            ->where('updated_at', '>=', $since)
            ->count();
    }
}
