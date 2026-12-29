<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;

/**
 * The owner's work experience from the profile (P2-04), as a timeline or a list:
 * the role, the organization and place, the months worked and a description.
 */
final class ExperienceSection extends ProfileCollectionSection
{
    public function key(): string
    {
        return ProfileCollections::EXPERIENCE;
    }

    public function variants(): array
    {
        return ['timeline', 'list'];
    }

    protected function defaultLimit(): int
    {
        return 6;
    }

    protected function items(Locale $locale, ?array $ids, int $limit): array
    {
        return $this->collections->experience($locale, $ids, $limit);
    }
}
