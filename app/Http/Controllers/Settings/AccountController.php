<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Workspace\Contracts\WorkspaceDeletions;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Support\Tenancy\CurrentWorkspace;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The signed-in user's own settings. The forms post to Fortify's routes
 * (UpdateUserProfileInformation, UpdateUserPassword); the owner also finds the
 * deletion of the workspace here, and of the account with its last workspace (P3-13).
 */
class AccountController extends Controller
{
    public function edit(Request $request, CurrentWorkspace $current, WorkspaceOwners $owners, WorkspaceDeletions $deletions): View
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = $current->require();

        return view('settings.account', [
            'user' => $user,
            'timezone' => $user->timezone ?? $workspace->timezone,
            'isOwner' => $owners->ownerOf($workspace->id)?->is($user) === true,
            'purgeAfter' => $deletions->purgeAfter($workspace->id),
            'deletesAccount' => $deletions->deletesAccount($user, $workspace->id),
            'graceDays' => WorkspaceDeletions::GRACE_DAYS,
            'locales' => array_combine(
                array_map(static fn (Locale $locale): string => $locale->value, Locale::cases()),
                array_map(static fn (Locale $locale): string => $locale->nativeName(), Locale::cases()),
            ),
            'timezones' => array_combine(
                DateTimeZone::listIdentifiers(),
                array_map(static fn (string $zone): string => str_replace('_', ' ', $zone), DateTimeZone::listIdentifiers()),
            ),
        ]);
    }
}
