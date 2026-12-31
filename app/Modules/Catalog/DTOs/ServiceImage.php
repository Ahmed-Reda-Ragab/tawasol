<?php

declare(strict_types=1);

namespace App\Modules\Catalog\DTOs;

/**
 * A service's image ready for <x-sites.image>, shaped like the website library's images (S25).
 */
final readonly class ServiceImage
{
    public function __construct(
        public string $src,
        public string $srcset,
        public int $width,
        public int $height,
    ) {}
}
