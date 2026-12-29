<?php

declare(strict_types=1);

namespace App\Modules\Platform\Enums;

/**
 * Who may sign up during the private beta (P2-16, config beta.mode).
 */
enum BetaMode: string
{
    /** Anyone; the account is not a beta account. */
    case Open = 'open';

    /** Only with an invite code. */
    case Invite = 'invite';

    /** The sign-up page takes a waitlist entry; an approved entry gets an invite link. */
    case Waitlist = 'waitlist';

    /**
     * The configured mode. Anything unknown counts as Invite, so a typo never opens sign-up.
     */
    public static function configured(): self
    {
        $mode = config('beta.mode');

        return self::tryFrom(is_string($mode) ? strtolower(trim($mode)) : '') ?? self::Invite;
    }

    /**
     * Whether an account needs an invite code.
     */
    public function requiresInvite(): bool
    {
        return $this !== self::Open;
    }
}
