<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * One project in one language, as website sections show it. The texts other than the
 * title are null when they are not written in that language. The cover and the other
 * images (up to six) are public webp conversions; the originals stay private.
 *
 * The client's field, the problem, the solution, the tools and the result make it a case study (S28).
 */
final readonly class ProjectCard
{
    /**
     * @param  list<ProfileImage>  $images
     * @param  list<string>  $tools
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
        public ?string $category = null,
        public ?string $clientIndustry = null,
        public ?string $problem = null,
        public ?string $solution = null,
        public array $tools = [],
        public ?string $result = null,
        public bool $isFeatured = false,
    ) {}

    /**
     * The cover, else the first other image, else null.
     */
    public function mainImage(): ?ProfileImage
    {
        return $this->cover ?? $this->images[0] ?? null;
    }

    /**
     * Whether there is a story to open: the problem, the solution or the result.
     */
    public function isCaseStudy(): bool
    {
        return $this->problem !== null || $this->solution !== null || $this->result !== null;
    }
}
