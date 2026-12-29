<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * One weekday of a location's working hours (P3-15), in one language.
 *
 * - day: sat, sun, mon, tue, wed, thu or fri; isoDay: 1 (Monday) to 7 (Sunday).
 * - name: the day's name in that language.
 * - periods: the opening periods in order, each [opens, closes] as "HH:MM"; none when closed.
 * - text: the periods written out in that language ("10:00 AM – 2:00 PM · 5:00 PM – 9:00 PM"),
 *   or the word for closed.
 */
final readonly class OpeningDay
{
    /**
     * @param  list<array{0: string, 1: string}>  $periods
     */
    public function __construct(
        public string $day,
        public int $isoDay,
        public string $name,
        public array $periods,
        public string $text,
    ) {}

    public function isClosed(): bool
    {
        return $this->periods === [];
    }
}
