<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Profile\DTOs\ProfileCard;
use App\Modules\Profile\DTOs\SocialLink;
use App\Modules\Sites\DTOs\PageSeo;

/**
 * Builds the head of a public page from a published snapshot's SEO settings and the live
 * profile (plan §5.10, P1-10, P1-24). A setting the owner left empty falls back to the
 * profile, as SeoDefaults would generate it; the social image falls back to the profile photo.
 * Runs inside the website's workspace (it resolves library images).
 */
final class SiteSeo
{
    /**
     * og:locale for each language.
     *
     * @var array<string, string>
     */
    private const array OG_LOCALES = ['ar' => 'ar_AR', 'en' => 'en_US'];

    public function __construct(private readonly ImageSet $images) {}

    /**
     * @param  array<string, mixed>  $snapshot  a published snapshot (SnapshotBuilder)
     */
    public function for(string $slug, array $snapshot, Locale $locale, ?ProfileCard $profile): PageSeo
    {
        $seo = is_array($snapshot['seo'] ?? null) ? $snapshot['seo'] : [];
        $locales = $this->locales($snapshot);
        $default = $locales[0] ?? $locale;
        $siteName = $profile !== null && trim($profile->name) !== '' ? trim($profile->name) : (string) ($snapshot['name'] ?? $slug);

        $title = $this->text($seo, 'title', $locale) ?? ($profile?->headline ? $siteName.' — '.$profile->headline : $siteName);
        $description = $this->text($seo, 'description', $locale) ?? ($profile?->headline ?: null);
        $canonical = SiteAddress::url($slug, $locale, $default);
        $image = $this->image($seo, $locale) ?? $profile?->avatarUrl;

        $alternates = [];

        if (count($locales) > 1) {
            foreach ($locales as $language) {
                $alternates[] = ['hreflang' => $language->value, 'url' => SiteAddress::url($slug, $language, $default)];
            }

            $alternates[] = ['hreflang' => 'x-default', 'url' => SiteAddress::url($slug)];
        }

        return new PageSeo(
            title: $title,
            description: $description,
            canonical: $canonical,
            indexable: (bool) ($seo['index'] ?? true),
            image: $image,
            siteName: $siteName,
            ogLocale: self::OG_LOCALES[$locale->value],
            ogLocaleAlternates: array_values(array_map(
                static fn (Locale $language): string => self::OG_LOCALES[$language->value],
                array_filter($locales, static fn (Locale $language): bool => $language !== $locale),
            )),
            alternates: $alternates,
            jsonLd: $this->jsonLd($siteName, $locale, SiteAddress::url($slug), $profile),
        );
    }

    /**
     * Whether the owner lets search engines index the snapshot's site.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function indexable(array $snapshot): bool
    {
        return (bool) ($snapshot['seo']['index'] ?? true);
    }

    /**
     * The snapshot's languages, its default first.
     *
     * @param  array<string, mixed>  $snapshot
     * @return list<Locale>
     */
    public function locales(array $snapshot): array
    {
        $codes = is_array($snapshot['locales'] ?? null) ? $snapshot['locales'] : [];
        $locales = array_values(array_filter(array_map(
            static fn (mixed $code): ?Locale => is_string($code) ? Locale::tryFrom($code) : null,
            $codes,
        )));

        return $locales === [] ? [Locale::tryFrom((string) ($snapshot['default_locale'] ?? '')) ?? Locale::default()] : $locales;
    }

    /**
     * @param  array<string, mixed>  $seo
     */
    private function text(array $seo, string $key, Locale $locale): ?string
    {
        $value = $seo[$key][$locale->value] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * @param  array<string, mixed>  $seo
     */
    private function image(array $seo, Locale $locale): ?string
    {
        $uuid = $seo['image'][$locale->value] ?? null;

        return is_string($uuid) ? $this->images->find($uuid)?->src : null;
    }

    /**
     * Schema.org WebSite and, with a profile, Person (plan §5.10). Encoded with every
     * HTML-special character escaped, so owner text can never end the script tag.
     */
    private function jsonLd(string $siteName, Locale $locale, string $home, ?ProfileCard $profile): string
    {
        $graph = [[
            '@type' => 'WebSite',
            '@id' => $home.'#website',
            'url' => $home,
            'name' => $siteName,
            'inLanguage' => $locale->value,
        ]];

        if ($profile !== null) {
            $graph[] = array_filter([
                '@type' => 'Person',
                '@id' => $home.'#person',
                'name' => $profile->name,
                'jobTitle' => $profile->headline,
                'description' => $profile->bio,
                'image' => $profile->avatarUrl,
                'email' => $profile->publicEmail,
                'telephone' => $profile->publicPhone,
                'url' => $home,
                'sameAs' => array_map(static fn (SocialLink $link): string => $link->url, $profile->socialLinks),
            ], static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
        }

        return (string) json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }
}
