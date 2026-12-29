<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Profile\Actions\OpenProfile;
use App\Modules\Profile\Actions\RemoveProfileCv;
use App\Modules\Profile\Actions\SaveProfileCv;
use App\Modules\Profile\Contracts\ProfileCvs;
use App\Modules\Profile\Exceptions\StorageLimitReached;
use App\Modules\Profile\Http\Requests\UploadProfileCvRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The profile's CV in one language (P2-18): the owner downloads it (also from the draft
 * preview), uploads a new one or removes it. {locale} is a supported language; a CV
 * that is not there is a 404.
 */
class ProfileCvController extends Controller
{
    public function show(Request $request, OpenProfile $open, ProfileCvs $cvs, string $locale): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('view', $open->handle($user));

        $cv = $cvs->find(Locale::from($locale));

        abort_if($cv === null, 404);

        return Storage::disk($cv->disk)->download($cv->path, $cv->downloadName(), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function update(UploadProfileCvRequest $request, OpenProfile $open, SaveProfileCv $save, string $locale): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $open->handle($user);
        Gate::authorize('update', $profile);

        try {
            $save->handle($profile, Locale::from($locale), $request->file(UploadProfileCvRequest::FIELD));
        } catch (StorageLimitReached) {
            throw ValidationException::withMessages([UploadProfileCvRequest::FIELD => __('profile.cv.storage_full')])
                ->errorBag(UploadProfileCvRequest::errorBagFor($locale));
        }

        return to_route('profile.edit')->withFragment('cv')->with('status', __('profile.status.cv_saved'));
    }

    public function destroy(Request $request, OpenProfile $open, RemoveProfileCv $remove, string $locale): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $open->handle($user);
        Gate::authorize('update', $profile);

        abort_if($profile->cv(Locale::from($locale)) === null, 404);

        $remove->handle($profile, Locale::from($locale));

        return to_route('profile.edit')->withFragment('cv')->with('status', __('profile.status.cv_removed'));
    }
}
