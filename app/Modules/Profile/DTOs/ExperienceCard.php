<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * One role in one language, as website sections show it. start and end are the months
 * written out in that language ("مارس 2021"); end is null while the role is current.
 * The other texts are null when they are not written in that language.
 */
final readonly class ExperienceCard
{
    public function __construct(
        public string $id,
        public string $role,
        public ?string $organization,
        public ?string $location,
        public ?string $description,
        public int $startYear,
        public int $startMonth,
        public ?int $endYear,
        public ?int $endMonth,
        public bool $isCurrent,
        public string $start,
        public ?string $end,
    ) {}

    /**
     * The start for a <time datetime>: "2021-03".
     */
    public function startDate(): string
    {
        return sprintf('%04d-%02d', $this->startYear, $this->startMonth);
    }

    /**
     * The end for a <time datetime>, or null while the role is current.
     */
    public function endDate(): ?string
    {
        return $this->endYear === null || $this->endMonth === null ? null : sprintf('%04d-%02d', $this->endYear, $this->endMonth);
    }
}
