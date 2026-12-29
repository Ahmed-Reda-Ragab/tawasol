<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

/**
 * Where one delivery stands (plan §8.6): pending until it is sent, failed once
 * every try failed, skipped when there was nothing left to send (the channel
 * was turned off or the lead deleted meanwhile, or Telegram is not available).
 */
enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Skipped = 'skipped';

    /**
     * Its name in the delivery log (P3-10).
     */
    public function label(): string
    {
        return __('notifications.deliveries.statuses.'.$this->value);
    }

    /**
     * Its badge color in the delivery log.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Sent => 'green',
            self::Failed => 'red',
            self::Skipped => 'stone',
        };
    }
}
