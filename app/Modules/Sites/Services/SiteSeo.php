<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Profile\DTOs\ProfileCard;
use App\Modules\Profile\DTOs\SocialLink;
use App\Modules\Sites\DTOs\PageSeo;

/**
 * Builds the head of a public page from a published snapshot's SEO settings and the live
 * profile (plan §5.10, P1-10, P1-24, P2-10). A setting the owner left empty falls back to the
 * profile, as SeoDefaults would generate it; the social image falls back to the profile photo.
 * The site icon is the chosen library image's png conversions; the Search Console token is
 * checked again before it is printed. Runs inside the website's workspace (it resolves
 * library images).
 *
 * The JSON-LD describes the website (WebSite), the business behind it, typed from the
 * website's preset (businessType: Physician, Attorney, AccountingService, else
 * ProfessionalService), and, with a profile, the person who runs it (Person, worksFor).
 */
final class SiteSeo
{
    /**
     * og:locale for each language.
     *
     * @var array<string, string>
     */
    private const array OG_LOCALES = ['ar' => 'ar_AR', 'en' => 'en_US'];

    /**
     * The schema.org business type for a preset whose key holds one of the words.
     *
     * @var array<string, list<string>>
     */
    private const array BUSINESS_TYPES = [
        'Physician' => ['doctor', 'physician', 'clinic', 'dentist', 'medical'],
        'Attorney' => ['lawyer', 'attorney', 'legal', 'law'],
        'AccountingService' => ['accountant', 'accounting', 'audit', 'bookkeeping'],
    ];

    /**
     * The rel and sizes of each site icon conversion (Website::FAVICON_SIZES).
     *
     * @var array<string, array{rel: string, sizes: string}>
     */
    private const array ICONS = [
        'favicon-32' => ['rel' => 'icon', 'sizes' => '32x32'],
        'favicon-180' => ['rel' => 'apple-touch-icon', 'sizes' => '180x180'],
    ];

    public function __construct(private readonly ImageSet $images) {}

    /**
     * The preset key is fixed when the website is made, so like the slug it comes from the
     * website, and the snapshot (with its content hash) stays as published.
     *
     * @param  array<string, mixed>  $snapshot  a published snapshot (SnapshotBuilder)
     */
    public function for(string $slug, array $snapshot, Locale $locale, ?ProfileCard $profile, string $presetKey = ''): PageSeo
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
            jsonLd: $this->jsonLd($siteName, $locale, SiteAddress::url($slug), $profile, [
                'type' => self::businessType($presetKey),
                'description' => $description,
                'image' => $image,
            ]),
            icons: $this->icons($seo),
            verification: $this->verification($seo),
        );
    }

    /**
     * The schema.org type of the business behind a website made from this preset: a word of
     * the key (doctor, lawyer, accountant…) picks a specific type, else ProfessionalService.
     */
    public static function businessType(string $presetKey): string
    {
        $words = preg_split('/[^a-z]+/', strtolower($presetKey), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach (self::BUSINESS_TYPES as $type => $keywords) {
            if (array_intersect($words, $keywords) !== []) {
                return $type;
            }
        }

        return 'ProfessionalService';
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
     * The site icon's link tags, from the png conversions that exist.
     *
     * @param  array<string, mixed>  $seo
     * @return list<array{rel: string, sizes: string, url: string}>
     */
    private function icons(array $seo): array
    {
        $uuid = $seo['favicon'] ?? null;

        if (! is_string($uuid) || $uuid === '') {
            return [];
        }

        $icons = [];

        foreach ($this->images->favicon($uuid) as $conversion => $url) {
            if (isset(self::ICONS[$conversion])) {
                $icons[] = [...self::ICONS[$conversion], 'url' => $url];
            }
        }

        return $icons;
    }

    /**
     * The Search Console token when it is one (letters, digits, "-" and "_"), else null.
     *
     * @param  array<string, mixed>  $seo
     */
    private function verification(array $seo): ?string
    {
        $token = $seo['google_site_verification'] ?? null;

        return is_string($token) && preg_match(SeoDefaults::VERIFICATION_PATTERN, $token) === 1 ? $token : null;
    }

    /**
     * Schema.org WebSite, the business ($business: its type, the page's description and
     * image) and, with a profile, Person (plan §5.10). Encoded with every HTML-special
     * character escaped, so owner text can never end the script tag.
     *
     * @param  array{type: string, description: string|null, image: string|null}  $business
     */
    private function jsonLd(string $siteName, Locale $locale, string $home, ?ProfileCard $profile, array $business): string
    {
        $filled = static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== [];
        $sameAs = $profile !== null ? array_map(static fn (SocialLink $link): string => $link->url, $profile->socialLinks) : [];

        $graph = [[
            '@type' => 'WebSite',
            '@id' => $home.'#website',
            'url' => $home,
            'name' => $siteName,
            'inLanguage' => $locale->value,
            'publisher' => ['@id' => $home.'#business'],
        ], array_filter([
            '@type' => $business['type'],
            '@id' => $home.'#business',
            'name' => $siteName,
            'url' => $home,
            'description' => $business['description'],
            'image' => $business['image'],
            'email' => $profile?->publicEmail,
            'telephone' => $profile?->publicPhone,
            'address' => $profile?->location,
            'sameAs' => $sameAs,
        ], $filled)];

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
                'sameAs' => $sameAs,
                'worksFor' => ['@id' => $home.'#business'],
            ], $filled);
        }

        return (string) json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
        );
    }
}
