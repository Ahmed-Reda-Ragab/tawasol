<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * One degree or course in one language, as website sections show it. The texts other
 * than the degree are null when they are not written in that language.
 */
final readonly class EducationCard
{
    public function __construct(
        public string $id,
        public string $degree,
        public ?string $institution,
        public ?string $field,
        public ?string $description,
        public ?int $startYear,
        public ?int $endYear,
    ) {}
}
