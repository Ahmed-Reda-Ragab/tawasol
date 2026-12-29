<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\Models\Website;
use Illuminate\Support\Str;

/**
 * A website's SEO settings, generated from the profile (plan §5.10, P1-24) and stored in
 * websites.seo, where the owner edits them:
 *
 *     index        bool: whether search engines may index the site
 *     title        per locale, generated within 60 characters: "{name} — {headline}"
 *     description  per locale, generated within 160: the first ~155 characters of the bio, else the headline
 *     image        per locale, a library image uuid; null shows the profile photo
 *
 * and, once the owner sets them on the SEO page (P2-09), never generated:
 *
 *     favicon                   a library image uuid, the site icon (Website::FAVICON_SIZES)
 *     google_site_verification  the content of Search Console's verification meta tag
 *
 * A language that is turned off keeps its values, so turning it on again brings them back.
 *
 * TITLE_MAX and DESCRIPTION_MAX are the lengths search results show in full: the SEO page
 * counts against them and warns beyond, but accepts up to TITLE_LIMIT and DESCRIPTION_LIMIT.
 *
 * CreateWebsite fills them; older websites get them the first time their SEO page opens
 * or they are published. Runs inside the website's workspace (it reads the profile).
 */
final class SeoDefaults
{
    public const int TITLE_MAX = 60;

    public const int DESCRIPTION_MAX = 160;

    public const int TITLE_LIMIT = 120;

    public const int DESCRIPTION_LIMIT = 320;

    /**
     * A Search Console verification token: what may be stored and printed in its meta tag.
     */
    public const string VERIFICATION_PATTERN = '/^[A-Za-z0-9_-]{1,100}$/D';

    private const int DESCRIPTION_FROM_BIO = 155;

    public function __construct(private readonly ProfileReader $profiles) {}

    /**
     * @param  list<Locale>  $locales
     * @return array{index: bool, title: array<string, string>, description: array<string, string>, image: array<string, string|null>}
     */
    public function generate(array $locales, string $fallbackTitle): array
    {
        $seo = ['index' => true, 'title' => [], 'description' => [], 'image' => []];

        foreach ($locales as $locale) {
            [$title, $description] = $this->forLocale($locale, $fallbackTitle);
            $seo['title'][$locale->value] = $title;
            $seo['description'][$locale->value] = $description;
            $seo['image'][$locale->value] = null;
        }

        return $seo;
    }

    /**
     * Fills what an older website is missing (no settings at all, or a language added
     * since) without touching anything the owner wrote.
     */
    public function backfill(Website $website): void
    {
        $seo = is_array($website->seo) ? $website->seo : [];
        $complete = $seo;
        $complete['index'] = (bool) ($seo['index'] ?? true);

        foreach ($website->languages() as $locale) {
            if (array_key_exists($locale->value, (array) ($seo['title'] ?? []))) {
                continue;
            }

            [$title, $description] = $this->forLocale($locale, $website->name);
            $complete['title'][$locale->value] = $title;
            $complete['description'][$locale->value] = $description;
            $complete['image'][$locale->value] = $seo['image'][$locale->value] ?? null;
        }

        if ($complete !== $seo) {
            $website->forceFill(['seo' => $complete])->save();
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function forLocale(Locale $locale, string $fallbackTitle): array
    {
        $profile = $this->profiles->current($locale);
        $name = trim($profile->name ?? '') ?: $fallbackTitle;
        $headline = trim($profile->headline ?? '');
        $bio = trim((string) preg_replace('/\s+/u', ' ', strip_tags($profile->bio ?? '')));

        $title = $headline === '' ? $name : $name.' — '.$headline;
        $description = $bio !== '' ? Str::limit($bio, self::DESCRIPTION_FROM_BIO, '…', preserveWords: true) : $headline;

        return [
            Str::limit($title, self::TITLE_MAX - 1, '…'),
            Str::limit($description, self::DESCRIPTION_MAX - 1, '…'),
        ];
    }
}
