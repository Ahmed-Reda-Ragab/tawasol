<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Subscription;
use Carbon\CarbonImmutable;

/**
 * The founder discount of the current workspace (P4-14): given to the beta workspaces by
 * billing:migrate-beta and kept on the subscription it started or found (history included,
 * so a later change of plan keeps it). StartCheckout takes it off every payment ordered
 * before it ends, on any plan, period and currency; the billing and plans pages show it.
 */
final class FounderDiscounts
{
    /**
     * The discount the workspace has now, or null.
     *
     * @return array{percent: int, endsAt: CarbonImmutable}|null
     */
    public function current(): ?array
    {
        $subscription = Subscription::query()
            ->whereNotNull('discount_percent')
            ->where('discount_ends_at', '>', now())
            ->orderByDesc('discount_percent')
            ->first();

        if ($subscription === null || $subscription->discount_percent === null || $subscription->discount_ends_at === null) {
            return null;
        }

        return ['percent' => $subscription->discount_percent, 'endsAt' => $subscription->discount_ends_at->toImmutable()];
    }

    /**
     * Whether the workspace was ever given a founder discount (billing:migrate-beta ran for it).
     */
    public function given(): bool
    {
        return Subscription::query()->whereNotNull('discount_percent')->exists();
    }

    /**
     * The amount once the percent is taken off, in minor units, rounded half up.
     */
    public static function apply(int $amount, int $percent): int
    {
        $percent = max(0, min(100, $percent));

        return intdiv($amount * (100 - $percent) + 50, 100);
    }
}
