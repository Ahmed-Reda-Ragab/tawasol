<?php

declare(strict_types=1);

namespace App\Support\Privacy;

/**
 * A visitor's IP address as the product keeps it: an HMAC-SHA256 hex digest keyed with
 * the app key, so a raw IP is never stored and the hash cannot be reversed by trying
 * every address (plan §11.1). Rate limits, form submissions and click events use it.
 */
final class IpHash
{
    public static function of(?string $ip): ?string
    {
        if ($ip === null || trim($ip) === '') {
            return null;
        }

        return hash_hmac('sha256', trim($ip), (string) config('app.key'));
    }
}
