<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * The head of a public page (plan §5.10, P1-10): title, description, canonical URL,
 * robots, social tags, hreflang alternates and JSON-LD. Printed by sites/partials/seo;
 * every text is escaped there, and $jsonLd is already encoded so it cannot close its
 * script tag (JSON_HEX_TAG).
 */
final readonly class PageSeo
{
    /**
     * @param  list<string>  $ogLocaleAlternates  og:locale of the other languages
     * @param  list<array{hreflang: string, url: string}>  $alternates  every language and x-default; empty for one language
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public string $canonical,
        public bool $indexable,
        public ?string $image,
        public string $siteName,
        public string $ogLocale,
        public array $ogLocaleAlternates,
        public array $alternates,
        public string $jsonLd,
    ) {}
}
