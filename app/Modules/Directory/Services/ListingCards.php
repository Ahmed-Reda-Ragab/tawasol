<?php

declare(strict_types=1);

namespace App\Modules\Directory\Services;

use App\Enums\Locale;
use App\Modules\Directory\DTOs\ListingCard;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Reviews\Contracts\PublishedReviews;
use App\Modules\Sites\Contracts\LiveWebsites;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Contracts\Cache\Repository;

/**
 * Draws listings as cards. Each profile is read inside its own workspace and kept for a day
 * under the listing's revision, which moves when the profile, the services or the website change.
 */
final class ListingCards
{
    private const int TTL = 86400;

    public function __construct(
        private readonly LiveWebsites $websites,
        private readonly ProfileReader $profiles,
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly Repository $cache,
        private readonly PublishedReviews $reviews,
    ) {}

    /**
     * @param  iterable<DirectoryListing>  $listings
     * @return list<ListingCard>
     */
    public function for(iterable $listings, Locale $locale): array
    {
        $listings = collect($listings);
        $websites = $this->websites->get(array_values($listings->pluck('website_id')->all()));
        $reviews = $this->reviews->counts(array_keys($websites));
        $cards = [];

        foreach ($listings as $listing) {
            $website = $websites[$listing->website_id] ?? null;

            if ($website === null) {
                continue;
            }

            $profile = $this->profile($listing, $locale);

            $cards[] = new ListingCard(
                listingId: $listing->id,
                websiteId: $listing->website_id,
                workspaceId: $listing->workspace_id,
                name: $profile['name'] ?? $website->name,
                headline: $profile['headline'] ?? null,
                photoUrl: $profile['photo'] ?? null,
                category: $listing->category,
                governorate: $listing->governorate,
                worksOnline: $listing->works_online,
                url: $website->directoryUrlIn($locale),
                reviewsCount: in_array($listing->category, (array) config('reviews.closed_categories'), true) ? 0 : ($reviews[$listing->website_id] ?? 0),
            );
        }

        return $cards;
    }

    /**
     * @return array{name: string|null, headline: string|null, photo: string|null}
     */
    private function profile(DirectoryListing $listing, Locale $locale): array
    {
        return $this->cache->remember(
            "directory:{$listing->id}:r{$listing->revision}:{$locale->value}",
            self::TTL,
            function () use ($listing, $locale): array {
                $workspace = $this->workspaces->find($listing->workspace_id);
                $profile = $workspace === null ? null : $this->current->runAs($workspace, fn () => $this->profiles->current($locale));
                $name = trim((string) $profile?->name);

                return [
                    'name' => $name !== '' ? $name : null,
                    'headline' => $profile?->headline,
                    'photo' => $profile?->avatarUrl,
                ];
            },
        );
    }
}
