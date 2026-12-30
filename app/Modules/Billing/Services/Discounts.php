<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;

/**
 * The discount off the list prices right now (Q11, Q15): the launch discount everyone gets
 * (config billing.launch_discount) or the workspace's founder discount, whichever is bigger.
 * They are never added together. The public pricing page knows no workspace, so it asks for
 * the launch discount alone.
 */
final class Discounts
{
    public function __construct(
        private readonly FounderDiscounts $founders,
        private readonly Repository $config,
    ) {}

    /**
     * The launch discount in percent, or null when it is off or over.
     */
    public function launchPercent(): ?int
    {
        $percent = (int) $this->config->get('billing.launch_discount.percent', 0);

        if ($percent < 1 || $percent > 99) {
            return null;
        }

        $endsAt = $this->launchEndsAt();

        return $endsAt === null || $endsAt->isFuture() ? $percent : null;
    }

    /**
     * The end of the launch discount's last day (app timezone), or null when no day is set.
     */
    public function launchEndsAt(): ?CarbonImmutable
    {
        $until = $this->config->get('billing.launch_discount.until');

        return is_string($until) && trim($until) !== '' ? CarbonImmutable::parse($until)->endOfDay() : null;
    }

    /**
     * What the current workspace gets off every payment it orders now, or null.
     */
    public function percent(): ?int
    {
        $best = max($this->launchPercent() ?? 0, $this->founders->current()['percent'] ?? 0);

        return $best > 0 ? $best : null;
    }

    /**
     * The founder discount, when it is the one that applies; null while the launch discount is as good or better.
     *
     * @return array{percent: int, endsAt: CarbonImmutable}|null
     */
    public function founder(): ?array
    {
        $founder = $this->founders->current();

        return $founder !== null && $founder['percent'] > ($this->launchPercent() ?? 0) ? $founder : null;
    }

    /**
     * The amount once the percent is taken off, in minor units, rounded half up.
     */
    public static function apply(int $amount, ?int $percent): int
    {
        return $percent === null ? $amount : FounderDiscounts::apply($amount, $percent);
    }
}
