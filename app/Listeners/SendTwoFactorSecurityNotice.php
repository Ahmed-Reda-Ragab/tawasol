<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Notifications\AccountSecurityNotice;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

/**
 * Emails the account holder when two-step verification is turned on (once its first code is
 * confirmed) or off (P4-13, ASVS 2.2.3). Found by event discovery (bootstrap/app.php), which
 * registers it for both events of the union.
 */
final class SendTwoFactorSecurityNotice
{
    public function handle(TwoFactorAuthenticationConfirmed|TwoFactorAuthenticationDisabled $event): void
    {
        $change = $event instanceof TwoFactorAuthenticationConfirmed
            ? AccountSecurityNotice::TWO_FACTOR_ENABLED
            : AccountSecurityNotice::TWO_FACTOR_DISABLED;

        $event->user->notify(new AccountSecurityNotice($change));
    }
}
