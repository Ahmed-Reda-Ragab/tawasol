<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Profile\DTOs\ProjectCard;
use App\Modules\Sites\DTOs\SiteContext;

/**
 * The owner's projects from the profile (P2-04, P2-06), as a grid of cards or a list
 * with every image. Unlike the portfolio, whose projects are typed into the section,
 * these stay in step with the profile. Their images live in the workspace's profile
 * media, so they arrive as ProfileImage DTOs with their URLs, not as library uuids.
 *
 * Featured projects come first, a case study opens from its project, and with two or more
 * categories visitors can filter the projects (S28).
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

    /**
     * @return array{items: list<ProjectCard>, categories: list<string>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $items = $this->items($site->locale, $this->chosenIds($binding), $this->limit($binding));
        $categories = array_map(static fn (ProjectCard $project): ?string => $project->category, $items);

        return [
            'items' => $items,
            'categories' => array_values(array_unique(array_filter($categories, static fn (?string $category): bool => $category !== null))),
        ];
    }

    protected function defaultLimit(): int
    {
        return 6;
    }

    /**
     * @return list<ProjectCard>
     */
    protected function items(Locale $locale, ?array $ids, int $limit): array
    {
        return $this->collections->projects($locale, $ids, $limit);
    }
}
