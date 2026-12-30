<?php

declare(strict_types=1);

namespace App\Modules\Directory\DTOs;

/**
 * What an owner chose for a website's place in the directory: one category, one governorate
 * or null, and whether they work with clients online.
 */
final readonly class DirectoryChoice
{
    public function __construct(
        public string $category,
        public ?string $governorate,
        public bool $worksOnline,
    ) {}
}
