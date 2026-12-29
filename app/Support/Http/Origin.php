<?php

declare(strict_types=1);

namespace App\Support\Http;

/**
 * The origin (scheme://host[:port]) of a configured URL, for Content-Security-Policy source
 * lists: ASSET_URL, a disk's public URL or a payment gateway's checkout address.
 */
final class Origin
{
    /**
     * The URL's origin, or an empty string when it is not an absolute http(s) URL.
     */
    public static function of(mixed $url): string
    {
        $parts = is_string($url) ? parse_url($url) : false;

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host']) || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return '';
        }

        return strtolower($parts['scheme']).'://'.strtolower($parts['host']).(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
