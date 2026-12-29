<?php

declare(strict_types=1);

namespace App\Modules\Platform\Enums;

/**
 * Where a waitlist entry is (P2-16): waiting for staff, or invited by email.
 */
enum WaitlistStatus: string
{
    case Waiting = 'waiting';
    case Invited = 'invited';

    public function label(): string
    {
        return __('beta.waitlist.statuses.'.$this->value);
    }

    /**
     * Badge color in the admin area.
     */
    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'amber',
            self::Invited => 'green',
        };
    }

    /**
     * @return array<string, string> value => label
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
