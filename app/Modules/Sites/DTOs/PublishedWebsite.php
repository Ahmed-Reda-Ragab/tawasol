<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use Carbon\CarbonImmutable;

/**
 * A website visitors can see (PublishedWebsites): its public address and when it was last published.
 */
final readonly class PublishedWebsite
{
    public function __construct(
        public string $id,
        public string $name,
        public string $host,
        public string $url,
        public ?CarbonImmutable $publishedAt,
    ) {}
}
