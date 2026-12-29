<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;

/**
 * The owner's degrees and studies from the profile (P2-04), as a timeline or a list:
 * the degree, the institution and field, the years and a description.
 */
final class EducationSection extends ProfileCollectionSection
{
    public function key(): string
    {
        return ProfileCollections::EDUCATION;
    }

    public function variants(): array
    {
        return ['timeline', 'list'];
    }

    protected function defaultLimit(): int
    {
        return 4;
    }

    protected function items(Locale $locale, ?array $ids, int $limit): array
    {
        return $this->collections->education($locale, $ids, $limit);
    }
}
