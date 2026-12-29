<?php

declare(strict_types=1);

namespace App\Modules\Billing\Exceptions;

use RuntimeException;

/**
 * An owner or staff action Billing refuses for a reason the person can act on (the trial was
 * already used, the plan is not sold in that currency…). $reason names the message in
 * lang/{locale}/billing.php under refused.
 */
final class BillingActionRefused extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct("Billing refused the action: {$reason}.");
    }

    public static function trialUsed(): self
    {
        return new self('trial_used');
    }

    public static function trialOnBeta(): self
    {
        return new self('trial_on_beta');
    }

    public static function alreadySubscribed(): self
    {
        return new self('already_subscribed');
    }

    public static function notCancelable(): self
    {
        return new self('not_cancelable');
    }

    public static function notForSale(): self
    {
        return new self('not_for_sale');
    }

    public static function paymentNotPending(): self
    {
        return new self('payment_not_pending');
    }

    public static function notManual(): self
    {
        return new self('not_manual');
    }

    public static function tooManyWebsites(): self
    {
        return new self('too_many_websites');
    }

    public function message(): string
    {
        return __('billing.refused.'.$this->reason);
    }
}
