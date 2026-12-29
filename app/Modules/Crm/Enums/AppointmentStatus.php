<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * Where an appointment request stands (plan §7.3, P3-16). A visitor's request starts as
 * requested; the owner confirms it with a final time or declines it, and a confirmed one
 * ends as completed, no_show or cancelled. Proposing another time keeps it requested.
 */
enum AppointmentStatus: string
{
    case Requested = 'requested';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    /**
     * The status's name, in the given language or the current one.
     */
    public function label(?string $locale = null): string
    {
        return __('appointments.statuses.'.$this->value, [], $locale);
    }

    /**
     * Badge color in the dashboard.
     */
    public function color(): string
    {
        return match ($this) {
            self::Requested => 'amber',
            self::Confirmed => 'green',
            self::Declined, self::Cancelled => 'stone',
            self::Completed => 'brand',
            self::NoShow => 'red',
        };
    }

    /**
     * Whether the owner still has to act on it, or meet the visitor.
     */
    public function isOpen(): bool
    {
        return $this === self::Requested || $this === self::Confirmed;
    }

    /**
     * The statuses the owner may set directly from this one (confirming goes through
     * its own form, with a time).
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::Requested => [self::Declined, self::Cancelled],
            self::Confirmed => [self::Completed, self::NoShow, self::Cancelled],
            default => [],
        };
    }

    /**
     * The statuses set from the status form (AppointmentStatusController).
     *
     * @return list<self>
     */
    public static function settable(): array
    {
        return [self::Declined, self::Completed, self::NoShow, self::Cancelled];
    }
}
