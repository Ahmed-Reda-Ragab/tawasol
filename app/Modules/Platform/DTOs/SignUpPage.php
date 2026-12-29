<?php

declare(strict_types=1);

namespace App\Modules\Platform\DTOs;

/**
 * What the sign-up page shows during the private beta (P2-16, BetaAccess::signUpPage).
 *
 * - waitlist: the waitlist form instead of the account form.
 * - asksForInvite: the account form has an invite code field.
 * - inviteCode: the code to fill in (from ?invite= or a waitlist invite link).
 * - fromInviteLink: the page was opened from a valid, signed waitlist invite link, so the
 *   code is shown read-only and name and email come from the waitlist entry.
 * - name, email: what to fill in for that person.
 * - notice: a translated message for a link that no longer works.
 */
final readonly class SignUpPage
{
    public function __construct(
        public bool $waitlist,
        public bool $asksForInvite,
        public ?string $inviteCode = null,
        public bool $fromInviteLink = false,
        public ?string $name = null,
        public ?string $email = null,
        public ?string $notice = null,
    ) {}
}
