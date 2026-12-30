<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Contracts;

use Illuminate\Http\Request;

/**
 * Visits to Tawasol's home page that came from a link Tawasol placed somewhere, such as the
 * "Made with Tawasol" badge on free-plan websites (P4-09) or an owner's invite link. Counted without cookies and
 * without personal data: one ProductEvents::REFERRAL_VISIT with the source, the referring
 * website's address and the page language. Bots, link previews and prefetches are not
 * counted (the same filter as site visits). Never throws.
 */
interface Referrals
{
    /**
     * The sources a referral may name (?ref=).
     */
    public const array SOURCES = ['badge', 'invite'];

    /**
     * @param  string  $source  one of SOURCES; anything else is ignored
     * @param  string|null  $site  the address (slug) of the website the visitor came from
     */
    public function record(Request $request, string $source, ?string $site = null): void;
}
