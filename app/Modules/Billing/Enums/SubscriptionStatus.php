<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

/**
 * Where a subscription is (P4-03). The moves it may make are listed here and only here
 * (SubscriptionLifecycle refuses any other):
 *
 *     trialing → active | expired | canceled
 *     active   → past_due | grace | canceled
 *     past_due → active | grace | canceled
 *     grace    → active | expired | canceled
 *     canceled → expired
 *     expired  (final)
 *
 * - trialing: the one free trial, until trial_ends_at; it expires without a grace period.
 * - active: paid until current_period_end. Paying again keeps it active (a renewal).
 * - past_due: a recurring renewal failed; the gateway retries for past_due_days.
 * - grace: the period is over and unpaid; the plan is kept until grace_ends_at.
 * - canceled: the owner canceled (usable until current_period_end, then expired), or a new
 *   subscription replaced it (ended at once).
 * - expired: over; the workspace falls back to the beta or the default plan.
 */
enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Grace = 'grace';
    case Canceled = 'canceled';
    case Expired = 'expired';

    /**
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::Trialing => [self::Active, self::Expired, self::Canceled],
            self::Active => [self::PastDue, self::Grace, self::Canceled],
            self::PastDue => [self::Active, self::Grace, self::Canceled],
            self::Grace => [self::Active, self::Expired, self::Canceled],
            self::Canceled => [self::Expired],
            self::Expired => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }

    /**
     * Whether the subscription's plan applies in this status. A canceled subscription
     * also needs its period to be running (Subscription::givesPlan).
     */
    public function keepsPlan(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue, self::Grace, self::Canceled], true);
    }

    public function label(): string
    {
        return __('billing.statuses.'.$this->value);
    }

    /**
     * Badge color in the dashboard and the admin area.
     */
    public function color(): string
    {
        return match ($this) {
            self::Trialing => 'blue',
            self::Active => 'green',
            self::PastDue, self::Grace => 'amber',
            self::Canceled => 'stone',
            self::Expired => 'red',
        };
    }
}
