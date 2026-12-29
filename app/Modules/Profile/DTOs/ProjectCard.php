<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * One project in one language, as website sections show it. The texts other than the
 * title are null when they are not written in that language. The cover and the other
 * images (up to six) are public webp conversions; the originals stay private.
 */
final readonly class ProjectCard
{
    /**
     * @param  list<ProfileImage>  $images
     */
    public function __construct(
        public string $id,
        public string $title,
        public ?string $summary,
        public ?string $role,
        public ?string $link,
        public ?int $year,
        public ?ProfileImage $cover,
        public array $images,
    ) {}

    /**
     * The cover, else the first other image, else null.
     */
    public function mainImage(): ?ProfileImage
    {
        return $this->cover ?? $this->images[0] ?? null;
    }
}
