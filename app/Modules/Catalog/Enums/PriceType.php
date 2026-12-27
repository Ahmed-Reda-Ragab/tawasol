<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

/**
 * How a service's price is shown (plan §7.1).
 */
enum PriceType: string
{
    case Fixed = 'fixed';
    case StartingAt = 'starting_at';
    case Hourly = 'hourly';
    case OnRequest = 'on_request';
    case Hidden = 'hidden';

    public function label(): string
    {
        return __('services.price_types.'.$this->value);
    }

    /**
     * Whether this type is shown with an amount.
     */
    public function hasAmount(): bool
    {
        return in_array($this, [self::Fixed, self::StartingAt, self::Hourly], true);
    }
}
