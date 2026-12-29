<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

use Carbon\CarbonImmutable;

/**
 * The quick picks for a lead's follow-up (P3-05): tomorrow, in 3 days or in a week, each
 * at 9:00 in the owner's time zone, or a day and time the owner chooses.
 */
enum FollowUpPick: string
{
    case Tomorrow = 'tomorrow';
    case InThreeDays = 'three_days';
    case NextWeek = 'next_week';
    case Custom = 'custom';

    /** The hour of the day a quick pick lands on, in the owner's time zone. */
    public const int HOUR = 9;

    /**
     * The moment the pick means, in UTC.
     *
     * @param  CarbonImmutable  $now  now, in the owner's time zone
     * @param  CarbonImmutable|null  $custom  the chosen moment, for Custom
     */
    public function at(CarbonImmutable $now, ?CarbonImmutable $custom = null): ?CarbonImmutable
    {
        $days = match ($this) {
            self::Tomorrow => 1,
            self::InThreeDays => 3,
            self::NextWeek => 7,
            self::Custom => null,
        };

        if ($days === null) {
            return $custom?->utc();
        }

        return $now->startOfDay()->addDays($days)->setTime(self::HOUR, 0)->utc();
    }

    public function label(): string
    {
        return __('crm.follow_up.picks.'.$this->value);
    }
}
