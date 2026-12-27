<?php

declare(strict_types=1);

namespace App\Modules\Catalog\DTOs;

/**
 * One service in one language, as website sections show it (plan §5.3).
 */
final readonly class ServiceCard
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $summary,
        public ?string $description,
        public ?string $price,
    ) {}
}
