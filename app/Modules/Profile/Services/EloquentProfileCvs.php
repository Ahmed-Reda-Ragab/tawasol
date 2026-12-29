<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCvs;
use App\Modules\Profile\DTOs\CvFile;
use App\Modules\Profile\Models\ProfessionalProfile;

final class EloquentProfileCvs implements ProfileCvs
{
    public function locales(): array
    {
        $profile = ProfessionalProfile::query()->first();

        if ($profile === null) {
            return [];
        }

        return array_values(array_filter(Locale::cases(), static fn (Locale $locale): bool => $profile->cv($locale) !== null));
    }

    public function find(Locale $locale): ?CvFile
    {
        $profile = ProfessionalProfile::query()->first();
        $media = $profile?->cv($locale);

        if ($profile === null || $media === null) {
            return null;
        }

        return new CvFile(
            locale: $locale,
            disk: $media->disk,
            path: $media->getPathRelativeToRoot(),
            size: (int) $media->size,
            ownerName: (string) $profile->getTranslation('name', $locale->value),
            uploadedAt: $media->created_at,
        );
    }
}
