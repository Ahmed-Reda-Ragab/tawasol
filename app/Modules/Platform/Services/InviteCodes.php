<?php

declare(strict_types=1);

namespace App\Modules\Platform\Services;

use App\Modules\Platform\Models\BetaInvite;

/**
 * The format of beta invite codes (P2-16). Codes are compared upper case without spaces,
 * so "abcd efgh" finds "ABCDEFGH". A made-up code is three groups of four characters from
 * an alphabet without look-alikes (no 0/O, 1/I/L): about 10^18 codes, so one cannot be guessed.
 */
final class InviteCodes
{
    public const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * What a code staff type may look like: letters, digits and hyphens.
     */
    public const string PATTERN = '/^[A-Z0-9](?:[A-Z0-9-]{2,30}[A-Z0-9])$/';

    public function normalize(string $code): string
    {
        return strtoupper((string) preg_replace('/\s+/u', '', $code));
    }

    /**
     * A new code that no invite has yet.
     */
    public function generate(): string
    {
        do {
            $code = implode('-', [$this->group(), $this->group(), $this->group()]);
        } while (BetaInvite::query()->where('code', $code)->exists());

        return $code;
    }

    private function group(): string
    {
        $group = '';
        $last = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < 4; $i++) {
            $group .= self::ALPHABET[random_int(0, $last)];
        }

        return $group;
    }
}
