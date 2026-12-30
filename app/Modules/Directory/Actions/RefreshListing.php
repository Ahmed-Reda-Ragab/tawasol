<?php

declare(strict_types=1);

namespace App\Modules\Directory\Actions;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Directory\Services\DirectoryCatalog;
use App\Modules\Directory\Services\SearchText;
use App\Modules\Profile\Contracts\ProfileReader;

/**
 * Rebuilds what the directory derives from the owner's profile and services: the text the
 * search looks in (both languages), how complete the profile is, and the revision that retires
 * the cached card. Runs inside the listing's workspace.
 */
final class RefreshListing
{
    private const int MAX_TEXT = 8000;

    public function __construct(
        private readonly ProfileReader $profiles,
        private readonly ServiceCatalog $services,
        private readonly DirectoryCatalog $catalog,
    ) {}

    public function handle(DirectoryListing $listing): void
    {
        $words = [];
        $filled = ['photo' => 0, 'headline' => 0, 'bio' => 0, 'services' => 0];

        foreach (Locale::cases() as $locale) {
            $words[] = $this->catalog->category($listing->category, $locale);

            if ($listing->governorate !== null) {
                $words[] = $this->catalog->governorate($listing->governorate, $locale);
            }

            $profile = $this->profiles->current($locale);
            $services = $this->services->active($locale);

            if ($profile !== null) {
                array_push($words, $profile->name, (string) $profile->headline, (string) $profile->location);
                $filled['photo'] = $profile->avatarUrl !== null ? 3 : $filled['photo'];
                $filled['headline'] = $profile->headline !== null ? 2 : $filled['headline'];
                $filled['bio'] = $profile->bio !== null ? 1 : $filled['bio'];
            }

            foreach ($services as $service) {
                $words[] = $service->name;
                $filled['services'] = 2;
            }

            // Last, so a long bio is what gets cut.
            $words[] = (string) $profile?->bio;
        }

        $listing->forceFill([
            'search_text' => mb_substr(SearchText::normalize(implode(' ', $words)), 0, self::MAX_TEXT),
            'score' => array_sum($filled),
            'revision' => $listing->revision + 1,
        ])->save();
    }
}
