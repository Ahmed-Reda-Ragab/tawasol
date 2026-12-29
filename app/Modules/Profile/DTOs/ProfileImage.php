<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * A profile image ready for an <img> on a website, shaped like the website library's
 * images: the 960 px conversion as src, every conversion in srcset with its real width,
 * the size of src (so the page does not jump), and the largest conversion as full,
 * for a lightbox.
 */
final readonly class ProfileImage
{
    public function __construct(
        public string $uuid,
        public string $src,
        public string $srcset,
        public int $width,
        public int $height,
        public string $full,
    ) {}
}
