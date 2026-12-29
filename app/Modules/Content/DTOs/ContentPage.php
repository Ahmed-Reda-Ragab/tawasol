<?php

declare(strict_types=1);

namespace App\Modules\Content\DTOs;

use App\Enums\Locale;

/**
 * One Markdown page of Tawasol's own content (help articles, legal pages), in one language:
 * its front matter and its body. $html is the body rendered by MarkdownPages: raw HTML in
 * the file is stripped, so it is safe to print with {!! !!}.
 *
 * $meta holds the other front matter keys as strings (a help article's category and order).
 */
final readonly class ContentPage
{
    /**
     * @param  array<string, string>  $meta
     */
    public function __construct(
        public string $slug,
        public Locale $locale,
        public string $title,
        public string $summary,
        public string $html,
        public array $meta = [],
    ) {}

    public function meta(string $key, string $default = ''): string
    {
        return $this->meta[$key] ?? $default;
    }
}
