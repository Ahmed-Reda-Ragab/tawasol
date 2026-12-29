<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

/**
 * The visitor's IP hash as the CRM stores and blocks it. A value that is not a SHA-256
 * hex digest may be a raw IP passed by mistake, so it is hashed with the app key first.
 */
final class SubmissionIpHash
{
    public static function normalize(?string $ipHash): ?string
    {
        $ipHash = TextInput::clip($ipHash, 2048);

        if ($ipHash === null) {
            return null;
        }

        return preg_match('/\A[0-9a-f]{64}\z/i', $ipHash) === 1
            ? strtolower($ipHash)
            : hash_hmac('sha256', $ipHash, (string) config('app.key'));
    }
}
