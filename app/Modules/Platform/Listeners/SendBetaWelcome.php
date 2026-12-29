<?php

declare(strict_types=1);

namespace App\Modules\Platform\Listeners;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Platform\Mail\BetaWelcomeMail;
use App\Support\Tenancy\WorkspaceResolver;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Mail;

/**
 * Queues the beta welcome email (P2-16) when an account made with an invite is created,
 * in the owner's language. Registered is dispatched once per sign-up, after the account and
 * its workspace are saved; accounts outside the beta get no welcome email.
 */
final class SendBetaWelcome
{
    public function __construct(private readonly WorkspaceResolver $workspaces) {}

    public function handle(Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || $this->workspaces->forUser($user)?->beta !== true) {
            return;
        }

        Mail::to($user)->queue(
            (new BetaWelcomeMail($this->proUntil()))->locale($user->preferredLocale() ?? Locale::default()->value),
        );
    }

    /**
     * The last day of the beta plan (config beta.pro_until), or null when it has none.
     */
    private function proUntil(): ?CarbonImmutable
    {
        $until = config('beta.pro_until');

        if (! is_string($until) || trim($until) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($until, 'UTC')->startOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
