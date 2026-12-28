<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * A library image ready for an `<img>` on a website (P1-27): the 960 px conversion
 * as `src`, every conversion that exists in `srcset` with its real width, and the
 * size of `src`, so the browser reserves the right space before it loads.
 */
final readonly class SiteImage
{
    public function __construct(
        public string $uuid,
        public string $src,
        public string $srcset,
        public int $width,
        public int $height,
    ) {}
}
