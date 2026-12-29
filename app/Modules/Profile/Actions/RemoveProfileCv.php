<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Enums\Locale;
use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\ProfessionalProfile;

/**
 * Deletes the profile's CV in one language (P2-18); websites stop offering it, or offer
 * the other language's instead.
 */
final class RemoveProfileCv
{
    public function handle(ProfessionalProfile $profile, Locale $locale): void
    {
        $profile->clearMediaCollection(ProfessionalProfile::cvCollection($locale));

        ProfileUpdated::dispatch($profile->workspace_id);
    }
}
