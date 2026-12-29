<?php

declare(strict_types=1);

namespace App\Modules\Platform\Enums;

/**
 * Where a report is in staff review (P1-21): open until someone looks at it, reviewed
 * when nothing needed doing, actioned when the website was dealt with (suspended…).
 */
enum AbuseReportStatus: string
{
    case Open = 'open';
    case Reviewed = 'reviewed';
    case Actioned = 'actioned';

    public function label(): string
    {
        return __('abuse.statuses.'.$this->value);
    }

    /**
     * Badge color in the admin area.
     */
    public function color(): string
    {
        return match ($this) {
            self::Open => 'amber',
            self::Reviewed => 'stone',
            self::Actioned => 'green',
        };
    }

    /**
     * @return array<string, string> value => label, for a select
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}
