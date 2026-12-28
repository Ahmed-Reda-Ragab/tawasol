<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * A library image ready for an `<img>` on a website (P1-27): the 960 px conversion
 * as `src`, every conversion that exists in `srcset` with its real width, and the
 * size of `src`, so the browser reserves the right space before it loads.
 *
 * `full` is the largest conversion (lg, up to 1600 px), for a lightbox or a link to
 * the full-size image. It is `src` when the image was built without one.
 */
final readonly class SiteImage
{
    public string $full;

    public function __construct(
        public string $uuid,
        public string $src,
        public string $srcset,
        public int $width,
        public int $height,
        ?string $full = null,
    ) {
        $this->full = $full ?? $src;
    }
}
