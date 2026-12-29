<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

/**
 * pending (checkout started, waiting for the money) → paid | failed; paid → refunded.
 * Only a paid payment has a receipt.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return __('billing.payment_statuses.'.$this->value);
    }

    /**
     * Badge color in the dashboard and the admin area.
     */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Paid => 'green',
            self::Failed => 'red',
            self::Refunded => 'stone',
        };
    }
}
