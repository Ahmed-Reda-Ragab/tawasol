<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Sites\DTOs\SiteContext;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * «العنوان ومواعيد العمل»: the owner's locations from the profile (P3-15), as cards or a
 * compact list: the address, a map link, the phone and the working hours of each weekday.
 *
 * Today's row is not marked by the server: a public page is cached, so a mark drawn at
 * render time could be a day out. Views print the website's time zone instead
 * (data-timezone) and resources/js/site/hours.js marks today in the visitor's browser.
 */
final class LocationsSection extends ProfileCollectionSection
{
    public function key(): string
    {
        return ProfileCollections::LOCATIONS;
    }

    public function variants(): array
    {
        return ['cards', 'list'];
    }

    protected function defaultLimit(): int
    {
        return 6;
    }

    protected function items(Locale $locale, ?array $ids, int $limit): array
    {
        return $this->collections->locations($locale, $ids, $limit);
    }

    /**
     * The locations, and the time zone the hours are read in (the workspace's).
     *
     * @return array{items: list<object>, timezone: string}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        return [
            ...parent::viewData($content, $binding, $site),
            'timezone' => app(CurrentWorkspace::class)->get()->timezone ?? LocalizedFormatter::DEFAULT_TIMEZONE,
        ];
    }
}
