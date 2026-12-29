<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;

/**
 * The owner's projects from the profile (P2-04, P2-06), as a grid of cards or a list
 * with every image. Unlike the portfolio, whose projects are typed into the section,
 * these stay in step with the profile. Their images live in the workspace's profile
 * media, so they arrive as ProfileImage DTOs with their URLs, not as library uuids.
 */
final class ProjectsSection extends ProfileCollectionSection
{
    public function key(): string
    {
        return ProfileCollections::PROJECTS;
    }

    public function variants(): array
    {
        return ['grid', 'list'];
    }

    protected function defaultLimit(): int
    {
        return 6;
    }

    protected function items(Locale $locale, ?array $ids, int $limit): array
    {
        return $this->collections->projects($locale, $ids, $limit);
    }
}
