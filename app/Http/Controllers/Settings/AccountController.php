<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Tenancy\CurrentWorkspace;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The signed-in user's own settings. The forms post to Fortify's routes
 * (UpdateUserProfileInformation, UpdateUserPassword).
 */
class AccountController extends Controller
{
    public function edit(Request $request, CurrentWorkspace $current): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('settings.account', [
            'user' => $user,
            'timezone' => $user->timezone ?? $current->require()->timezone,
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
