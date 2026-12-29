<?php

declare(strict_types=1);

namespace App\Modules\Billing\Exceptions;

use App\Modules\Billing\Enums\SubscriptionStatus;
use LogicException;

/**
 * A subscription was asked to move to a status SubscriptionStatus::next() does not allow.
 * A bug or a stale request, never something to show the owner as is.
 */
final class IllegalTransition extends LogicException
{
    public static function between(SubscriptionStatus $from, SubscriptionStatus $to): self
    {
        return new self("A subscription cannot go from [{$from->value}] to [{$to->value}].");
    }
}
