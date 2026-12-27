<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Profile\Actions\OpenProfile;
use App\Modules\Profile\Actions\UpdateProfile;
use App\Modules\Profile\Http\Requests\UpdateProfileRequest;
use App\Support\Localization\Translations;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The owner's professional profile: one page, shown live on every website.
 */
class ProfileController extends Controller
{
    public function edit(Request $request, OpenProfile $open, CurrentWorkspace $current): View
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $open->handle($user);
        Gate::authorize('view', $profile);

        return view('profile.edit', [
            'profile' => $profile,
            'locales' => Translations::startingWith($current->require()->defaultLocale),
        ]);
    }

    public function update(UpdateProfileRequest $request, OpenProfile $open, UpdateProfile $update): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $open->handle($user);
        Gate::authorize('update', $profile);

        $update->handle($profile, $request->validated(), $request->file('photo'));

        return to_route('profile.edit')->with('status', __('profile.status.saved'));
    }
}
