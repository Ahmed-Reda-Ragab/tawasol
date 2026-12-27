<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * The profile in one language, as website sections show it (plan §5.3).
 *
 * The name falls back to another language so a page is never nameless; every
 * other text is null when it is not written in this language, so a website
 * never mixes languages.
 */
final readonly class ProfileCard
{
    /**
     * @param  list<SocialLink>  $socialLinks
     */
    public function __construct(
        public string $name,
        public ?string $headline,
        public ?string $bio,
        public ?string $location,
        public ?string $publicEmail,
        public ?string $publicPhone,
        public ?string $avatarUrl,
        public ?string $thumbnailUrl,
        public array $socialLinks,
    ) {}

    public function initials(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1));
    }
}
