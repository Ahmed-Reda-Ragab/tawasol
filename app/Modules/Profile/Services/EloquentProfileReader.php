<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\DTOs\ProfileCard;
use App\Modules\Profile\DTOs\SocialLink;
use App\Modules\Profile\Enums\SocialPlatform;
use App\Modules\Profile\Models\ProfessionalProfile;

final class EloquentProfileReader implements ProfileReader
{
    public function current(Locale $locale): ?ProfileCard
    {
        $profile = ProfessionalProfile::query()->first();

        if ($profile === null) {
            return null;
        }

        $text = static fn (string $field): ?string => ((string) $profile->getTranslationWithoutFallback($field, $locale->value)) ?: null;

        $links = [];
        foreach ($profile->social_links ?? [] as $link) {
            $platform = SocialPlatform::tryFrom($link['platform']);
            if ($platform !== null) {
                $links[] = new SocialLink($platform->value, $platform->label($locale->value), $link['url']);
            }
        }

        return new ProfileCard(
            name: (string) $profile->getTranslation('name', $locale->value),
            headline: $text('headline'),
            bio: $text('bio'),
            location: $text('location'),
            publicEmail: $profile->public_email,
            publicPhone: $profile->public_phone,
            avatarUrl: $profile->avatarUrl(),
            thumbnailUrl: $profile->avatarUrl('thumb'),
            socialLinks: $links,
            cvLocales: array_values(array_filter(Locale::cases(), static fn (Locale $language): bool => $profile->cv($language) !== null)),
        );
    }
}
