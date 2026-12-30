<?php

declare(strict_types=1);

namespace App\Modules\Directory\DTOs;

/**
 * A directory page with enough professionals to be worth finding in a search engine.
 */
final readonly class DirectoryPage
{
    public function __construct(
        public string $url,
        public int $count,
    ) {}
}
