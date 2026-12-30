<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;

/**
 * A website's public address (plan §5.9, D5): {app}/{slug}, or {slug}.{sites.domain}
 * once the websites have a domain of their own (config sites.address). Also the rules for its
 * slug: 3–40 characters of a–z, 0–9 and single hyphens, starting and ending with a letter or
 * digit, and not on the reserved list (config sites.reserved_slugs).
 *
 * URLs come from the named public routes, so locally they carry the app's port
 * (http://localhost:8000/sara) and on a server the request's scheme.
 */
final class SiteAddress
{
    public const string SLUG_PATTERN = '/^(?=.{3,40}$)[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * Placeholder slugs that CreateWebsite gives until the owner picks one.
     */
    public const string PROVISIONAL_PATTERN = '/^site-[a-z0-9]{8}$/';

    public static function isWellFormed(string $slug): bool
    {
        return preg_match(self::SLUG_PATTERN, $slug) === 1;
    }

    public static function isReserved(string $slug): bool
    {
        /** @var list<string> $reserved */
        $reserved = config('sites.reserved_slugs', []);

        return in_array($slug, $reserved, true);
    }

    /**
     * Whether visitors can be sent to this slug: well formed and not reserved.
     */
    public static function isUsable(string $slug): bool
    {
        return self::isWellFormed($slug) && ! self::isReserved($slug);
    }

    public static function isProvisional(string $slug): bool
    {
        return preg_match(self::PROVISIONAL_PATTERN, $slug) === 1;
    }

    /**
     * Whether websites live on {slug}.{sites.domain} instead of under the app's own domain.
     */
    public static function usesSubdomains(): bool
    {
        return config('sites.address') === 'subdomain';
    }

    /**
     * What {site} matches in /{site}: a slug that is not reserved, since the app's own pages are
     * at the root too.
     */
    public static function pathPattern(): string
    {
        /** @var list<string> $reserved */
        $reserved = config('sites.reserved_slugs', []);

        return '(?!(?:'.implode('|', array_map(preg_quote(...), $reserved)).')(?![a-z0-9-]))[a-z0-9-]{3,40}';
    }

    /**
     * What people read before and after the slug in an address, without the scheme:
     * "tawasol.app/" and "", or "" and ".tawasol.site".
     *
     * @return array{before: string, after: string}
     */
    public static function around(): array
    {
        if (self::usesSubdomains()) {
            return ['before' => '', 'after' => '.'.config('sites.domain')];
        }

        $app = preg_replace('#^https?://#', '', rtrim((string) config('app.url'), '/'));

        return ['before' => $app.'/', 'after' => ''];
    }

    /**
     * The address as people read it, without the scheme.
     */
    public static function display(string $slug): string
    {
        $around = self::around();

        return $around['before'].$slug.$around['after'];
    }

    /**
     * The slug in a public address or a link to a page of the website, or null when it is not one:
     * "https://tawasol.app/sara/en" → "sara", or "sara.tawasol.site/en" → "sara".
     */
    public static function slugIn(string $address): ?string
    {
        $parts = parse_url(str_contains($address, '://') ? $address : 'http://'.$address);
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (self::usesSubdomains()) {
            $suffix = '.'.strtolower((string) config('sites.domain'));
            $slug = str_ends_with($host, $suffix) ? substr($host, 0, -strlen($suffix)) : '';
        } else {
            $isApp = $host === strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
            $first = strtolower(explode('/', trim((string) ($parts['path'] ?? ''), '/'))[0]);
            $slug = $isApp && ! self::isReserved($first) ? $first : '';
        }

        return self::isWellFormed($slug) ? $slug : null;
    }

    /**
     * The page in one language: the default language at "/", another one at "/{locale}".
     */
    public static function url(string $slug, ?Locale $locale = null, ?Locale $defaultLocale = null): string
    {
        $parameters = ['site' => $slug];

        if ($locale !== null && $locale !== $defaultLocale) {
            $parameters['locale'] = $locale->value;
        }

        return route('sites.page', $parameters);
    }
}
