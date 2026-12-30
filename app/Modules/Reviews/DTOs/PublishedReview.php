<?php

declare(strict_types=1);

namespace App\Modules\Reviews\DTOs;

/**
 * A review as visitors see it.
 */
final readonly class PublishedReview
{
    public function __construct(
        public string $name,
        public int $rating,
        public string $body,
    ) {}
}
