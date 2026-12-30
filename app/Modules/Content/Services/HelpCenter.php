<?php

declare(strict_types=1);

namespace App\Modules\Content\Services;

use App\Enums\Locale;
use App\Modules\Content\Contracts\HelpPages;
use App\Modules\Content\DTOs\ContentPage;

/**
 * The help center (P4-12): short articles in Arabic first and English, in Markdown under
 * resources/content/help/{ar,en}/{slug}.md, each with a title, a summary, a category (a key
 * of CATEGORIES) and an order within it. The search matches every word of the query in an
 * article's title or summary, ignoring case and Arabic letter variants.
 */
final class HelpCenter implements HelpPages
{
    /**
     * The categories, in the order the help center shows them; names in lang/*\/help.php.
     */
    public const array CATEGORIES = ['start', 'website', 'leads', 'account'];

    public function __construct(private readonly MarkdownPages $pages) {}

    /**
     * Every article in that language, by category then order.
     *
     * @return list<ContentPage>
     */
    public function articles(Locale $locale): array
    {
        $articles = $this->pages->all('help', $locale);

        usort($articles, static fn (ContentPage $a, ContentPage $b): int => [self::categoryRank($a), (int) $a->meta('order', '99'), $a->title]
            <=> [self::categoryRank($b), (int) $b->meta('order', '99'), $b->title]);

        return $articles;
    }

    /**
     * The articles by category, categories in order, empty ones left out.
     *
     * @return array<string, list<ContentPage>>
     */
    public function byCategory(Locale $locale, ?string $category = null): array
    {
        $grouped = [];

        foreach ($this->articles($locale) as $article) {
            $key = $article->meta('category');

            if ($category === null || $key === $category) {
                $grouped[$key][] = $article;
            }
        }

        return $grouped;
    }

    /**
     * The articles whose title or summary holds every word of the query.
     *
     * @return list<ContentPage>
     */
    public function search(string $query, Locale $locale): array
    {
        $words = array_values(array_filter(preg_split('/\s+/u', self::normalize($query)) ?: [], static fn (string $word): bool => $word !== ''));

        if ($words === []) {
            return [];
        }

        return array_values(array_filter($this->articles($locale), static function (ContentPage $article) use ($words): bool {
            $haystack = self::normalize($article->title.' '.$article->summary);

            foreach ($words as $word) {
                if (! str_contains($haystack, $word)) {
                    return false;
                }
            }

            return true;
        }));
    }

    public function find(string $slug, Locale $locale): ?ContentPage
    {
        return $this->pages->find('help', $slug, $locale);
    }

    public function urls(): array
    {
        return [
            route('help.index'),
            ...array_map(static fn (ContentPage $article): string => route('help.show', $article->slug), $this->articles(Locale::default())),
        ];
    }

    /**
     * The articles of the same category, except this one.
     *
     * @return list<ContentPage>
     */
    public function related(ContentPage $article): array
    {
        return array_values(array_filter(
            $this->byCategory($article->locale, $article->meta('category'))[$article->meta('category')] ?? [],
            static fn (ContentPage $other): bool => $other->slug !== $article->slug,
        ));
    }

    /**
     * Lower case, without Arabic diacritics and tatweel, with alef, yeh and teh marbuta forms folded.
     */
    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);

        return strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
    }

    private static function categoryRank(ContentPage $article): int
    {
        $rank = array_search($article->meta('category'), self::CATEGORIES, true);

        return $rank === false ? count(self::CATEGORIES) : $rank;
    }
}
