<?php

declare(strict_types=1);

namespace App\Modules\Billing\DTOs;

use Carbon\CarbonImmutable;

/**
 * The plan a workspace is on and, when it has one, its current subscription: $status is a
 * SubscriptionStatus value with its label and x-ui.badge color; $endsAt is when the plan
 * stops unless renewed (the trial's end, the period's end, or the grace period's end).
 * $beta: the workspace is on the private beta's plan.
 */
final readonly class SubscriptionSummary
{
    public function __construct(
        public string $plan,
        public string $planName,
        public ?string $status = null,
        public ?string $statusLabel = null,
        public ?string $statusColor = null,
        public ?CarbonImmutable $endsAt = null,
        public bool $cancelAtPeriodEnd = false,
        public bool $beta = false,
    ) {}

    public function hasSubscription(): bool
    {
        return $this->status !== null;
    }
}
