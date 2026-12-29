<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Enums\Locale;
use App\Modules\Content\DTOs\ContentPage;
use League\CommonMark\GithubFlavoredMarkdownConverter;

/**
 * Reads Tawasol's own Markdown content from resources/content/{collection}/{locale}/{slug}.md
 * (help articles, legal pages). A file starts with a small front matter, one "key: value"
 * per line between two "---" lines:
 *
 *     ---
 *     title: Publishing your website
 *     summary: One sentence.
 *     category: website
 *     order: 5
 *     ---
 *     ## A heading
 *
 * The body is GitHub-flavoured Markdown. Raw HTML is stripped and unsafe links are dropped,
 * so the rendered HTML is safe to print. Before rendering, {token}s are replaced by the
 * values given; afterwards every [[placeholder]] (text still to be decided, such as a legal
 * detail) becomes a highlighted <mark data-placeholder>.
 */
final class MarkdownPages
{
    private const string SLUG_PATTERN = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    private ?GithubFlavoredMarkdownConverter $converter = null;

    public function __construct(private readonly string $root) {}

    /**
     * The page, or null when the collection has no such file in that language.
     *
     * @param  array<string, string>  $replace  token (without braces) => value
     */
    public function find(string $collection, string $slug, Locale $locale, array $replace = []): ?ContentPage
    {
        if (preg_match(self::SLUG_PATTERN, $slug) !== 1 || preg_match(self::SLUG_PATTERN, $collection) !== 1) {
            return null;
        }

        $path = $this->path($collection, $locale, $slug);

        if (! is_file($path)) {
            return null;
        }

        ['meta' => $meta, 'body' => $body] = self::parse((string) file_get_contents($path));
        $tokens = [];

        foreach ($replace as $token => $value) {
            $tokens['{'.$token.'}'] = $value;
        }

        $title = strtr($meta['title'] ?? $slug, $tokens);
        $summary = strtr($meta['summary'] ?? '', $tokens);
        unset($meta['title'], $meta['summary']);

        return new ContentPage(
            slug: $slug,
            locale: $locale,
            title: $title,
            summary: $summary,
            html: $this->render(strtr($body, $tokens)),
            meta: $meta,
        );
    }

    /**
     * Every page of the collection in that language, by slug order.
     *
     * @return list<ContentPage>
     */
    public function all(string $collection, Locale $locale): array
    {
        $pages = [];

        foreach ($this->slugs($collection, $locale) as $slug) {
            $page = $this->find($collection, $slug, $locale);

            if ($page !== null) {
                $pages[] = $page;
            }
        }

        return $pages;
    }

    /**
     * The slugs the collection has in that language.
     *
     * @return list<string>
     */
    public function slugs(string $collection, Locale $locale): array
    {
        if (preg_match(self::SLUG_PATTERN, $collection) !== 1) {
            return [];
        }

        $slugs = array_map(static fn (string $file): string => basename($file, '.md'), glob($this->root.'/'.$collection.'/'.$locale->value.'/*.md') ?: []);
        $slugs = array_values(array_filter($slugs, static fn (string $slug): bool => preg_match(self::SLUG_PATTERN, $slug) === 1));
        sort($slugs);

        return $slugs;
    }

    /**
     * Splits a file into its front matter (lower-case keys, trimmed values) and its body.
     * A file without front matter is all body.
     *
     * @return array{meta: array<string, string>, body: string}
     */
    public static function parse(string $contents): array
    {
        $contents = str_replace("\r\n", "\n", ltrim($contents, "\u{FEFF}"));

        if (preg_match('/\A---\n(.*?)\n---\n?(.*)\z/s', $contents, $matches) !== 1) {
            return ['meta' => [], 'body' => $contents];
        }

        $meta = [];

        foreach (explode("\n", $matches[1]) as $line) {
            $separator = strpos($line, ':');

            if ($separator === false) {
                continue;
            }

            $key = strtolower(trim(substr($line, 0, $separator)));

            if ($key !== '') {
                $meta[$key] = trim(substr($line, $separator + 1));
            }
        }

        return ['meta' => $meta, 'body' => $matches[2]];
    }

    private function render(string $markdown): string
    {
        $this->converter ??= new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);

        $html = $this->converter->convert($markdown)->getContent();

        return (string) preg_replace('/\[\[([^\[\]<>]+?)\]\]/u', '<mark data-placeholder dir="auto">$1</mark>', $html);
    }

    private function path(string $collection, Locale $locale, string $slug): string
    {
        return $this->root.'/'.$collection.'/'.$locale->value.'/'.$slug.'.md';
    }
}
