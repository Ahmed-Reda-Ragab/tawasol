<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

/**
 * How a subscription is paid (plan §9.4): recurring, where the gateway charges a saved card
 * every period, or prepaid, where the owner pays for 1, 3 or 12 months at a time (wallets,
 * kiosks and bank transfers are one-time payments) and is reminded before the end.
 */
enum BillingMode: string
{
    case Recurring = 'recurring';
    case Prepaid = 'prepaid';

    public function label(): string
    {
        return __('billing.modes.'.$this->value);
    }
}
