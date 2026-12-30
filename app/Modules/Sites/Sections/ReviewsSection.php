<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Reviews\Contracts\PublishedReviews;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * Reviews written by the clients themselves on an invitation from a won lead, live from the
 * Reviews module. Unlike testimonials the owner cannot write or edit them, only choose which
 * ones show, and the section says so. No average is shown for that reason. Websites of the
 * presets in config reviews.closed_presets cannot add it.
 */
final class ReviewsSection extends AbstractSectionType
{
    public const string KEY = 'reviews';

    public const int LIMIT = 12;

    public function __construct(private readonly PublishedReviews $reviews) {}

    public static function isOpenTo(string $presetKey): bool
    {
        return ! in_array($presetKey, (array) config('reviews.closed_presets'), true);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function category(): SectionCategory
    {
        return SectionCategory::ProfileBound;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
        ];
    }

    public function variants(): array
    {
        return ['cards', 'carousel'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.reviews.title', [], $locale->value),
            'intro' => '',
        ];
    }

    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        return ['reviews' => $site->websiteId === null ? [] : $this->reviews->forWebsite($site->websiteId, self::LIMIT)];
    }
}
