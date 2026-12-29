<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Models\User;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * The time zone follow-ups are picked and listed in (P3-05): the signed-in member's,
 * else the current workspace's, else Africa/Cairo. It reads them at each call, so a
 * long-lived instance never keeps one request's workspace for the next.
 */
final readonly class OwnerTimezone
{
    public function current(): string
    {
        $user = auth()->user();

        return ($user instanceof User ? $user->timezone : null)
            ?? app(CurrentWorkspace::class)->get()->timezone
            ?? LocalizedFormatter::DEFAULT_TIMEZONE;
    }
}
