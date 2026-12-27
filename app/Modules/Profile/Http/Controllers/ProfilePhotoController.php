<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Profile\Actions\OpenProfile;
use App\Modules\Profile\Models\ProfessionalProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Removes the profile photo; websites fall back to the owner's initials.
 */
class ProfilePhotoController extends Controller
{
    public function destroy(Request $request, OpenProfile $open): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $open->handle($user);
        Gate::authorize('update', $profile);

        $profile->clearMediaCollection(ProfessionalProfile::AVATAR);

        return to_route('profile.edit')->with('status', __('profile.status.photo_removed'));
    }
}
