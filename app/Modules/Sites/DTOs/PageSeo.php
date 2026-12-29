<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * The head of a public page (plan §5.10, P1-10, P2-10): title, description, canonical URL,
 * robots, social tags, hreflang alternates, JSON-LD, the site icons and the Search Console
 * verification token. Printed by sites/partials/seo; every text is escaped there, and
 * $jsonLd is already encoded so it cannot close its script tag (JSON_HEX_TAG).
 */
final readonly class PageSeo
{
    /**
     * @param  list<string>  $ogLocaleAlternates  og:locale of the other languages
     * @param  list<array{hreflang: string, url: string}>  $alternates  every language and x-default; empty for one language
     * @param  list<array{rel: string, sizes: string, url: string}>  $icons  the site icon's png renditions; empty without one
     * @param  string|null  $verification  the google-site-verification token, already checked (SeoDefaults::VERIFICATION_PATTERN)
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
        public array $icons = [],
        public ?string $verification = null,
    ) {}
}
