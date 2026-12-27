<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\ProfessionalProfile;

/**
 * Deletes the profile photo and its conversions; websites show initials instead.
 */
final class RemoveProfilePhoto
{
    public function handle(ProfessionalProfile $profile): void
    {
        $profile->clearMediaCollection(ProfessionalProfile::AVATAR);

        ProfileUpdated::dispatch($profile->workspace_id);
    }
}
