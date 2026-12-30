<?php

declare(strict_types=1);

namespace App\Modules\Directory\DTOs;

/**
 * One professional as the directory shows them, in one language.
 */
final readonly class ListingCard
{
    public function __construct(
        public string $listingId,
        public string $websiteId,
        public string $workspaceId,
        public string $name,
        public ?string $headline,
        public ?string $photoUrl,
        public string $category,
        public ?string $governorate,
        public bool $worksOnline,
        public string $url,
        public int $reviewsCount = 0,
    ) {}

    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1));
    }
}
