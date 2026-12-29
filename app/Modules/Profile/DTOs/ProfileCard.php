<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

use App\Enums\Locale;

/**
 * The profile in one language, as website sections show it (plan §5.3).
 *
 * The name falls back to another language so a page is never nameless; every
 * other text is null when it is not written in this language, so a website
 * never mixes languages.
 *
 * $cvLocales are the languages the owner uploaded a CV in (P2-18), so a section can offer
 * the download without reading files.
 */
final readonly class ProfileCard
{
    /**
     * @param  list<SocialLink>  $socialLinks
     * @param  list<Locale>  $cvLocales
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
        public array $cvLocales = [],
    ) {}

    public function initials(): string
    {
        return mb_strtoupper(mb_substr(trim($this->name), 0, 1));
    }

    /**
     * The language of the CV to offer on a page in $locale: that language's CV, else
     * another language's, else null when the owner uploaded none.
     */
    public function cvLocaleFor(Locale $locale): ?Locale
    {
        return in_array($locale, $this->cvLocales, true) ? $locale : ($this->cvLocales[0] ?? null);
    }
}
