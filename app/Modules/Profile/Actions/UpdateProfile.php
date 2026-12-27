<?php

declare(strict_types=1);

namespace App\Modules\Profile\Actions;

use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Support\Localization\Translations;
use Illuminate\Http\UploadedFile;

/**
 * Saves the profile form: translated fields without blank languages, public
 * contact details, social links in the order given, and a new photo when one was chosen.
 */
final class UpdateProfile
{
    /**
     * @param  array<string, mixed>  $input  validated UpdateProfileRequest data
     */
    public function handle(ProfessionalProfile $profile, array $input, ?UploadedFile $photo = null): ProfessionalProfile
    {
        foreach ($profile->translatable as $field) {
            /** @var array<string, mixed>|null $values */
            $values = $input[$field] ?? null;
            $profile->replaceTranslations($field, Translations::filled($values));
        }

        /** @var array<int, array{platform: string, url: string}> $links */
        $links = $input['social_links'] ?? [];

        $profile->fill([
            'public_email' => $input['public_email'] ?? null,
            'public_phone' => $input['public_phone'] ?? null,
            'social_links' => array_map(
                static fn (array $link): array => ['platform' => $link['platform'], 'url' => $link['url']],
                array_values($links),
            ),
        ])->save();

        if ($photo !== null) {
            $profile->addMedia($photo)->toMediaCollection(ProfessionalProfile::AVATAR);
        }

        ProfileUpdated::dispatch($profile->workspace_id);

        return $profile;
    }
}
