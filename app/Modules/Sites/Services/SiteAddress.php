<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;

/**
 * A website's public address, {slug}.{sites.domain} (plan §5.9, D5), and the rules for
 * its slug: 3–40 characters of a–z, 0–9 and single hyphens, starting and ending with a
 * letter or digit, and not on the reserved list (config sites.reserved_slugs).
 *
 * URLs come from the named public routes, so locally they carry the app's port
 * (http://sara.localhost:8000) and on a server the request's scheme.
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
     * {slug}.{sites.domain}, without scheme or port.
     */
    public static function host(string $slug): string
    {
        return $slug.'.'.config('sites.domain');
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
