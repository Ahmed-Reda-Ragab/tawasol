<?php

declare(strict_types=1);

namespace App\Modules\Analytics\DTOs;

/**
 * Visits to public pages over a period (P3-11): page views, and visitors counted once a
 * day per website (so a visitor who comes back on three days counts three times).
 */
final readonly class VisitCounts
{
    public function __construct(
        public int $visits = 0,
        public int $uniqueVisitors = 0,
    ) {}

    public function plus(self $other): self
    {
        return new self($this->visits + $other->visits, $this->uniqueVisitors + $other->uniqueVisitors);
    }
}
