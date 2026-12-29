<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Profile\DTOs\SkillCard;
use App\Modules\Sites\DTOs\SiteContext;

/**
 * The owner's skills from the profile (P2-04), as chips or as bars that show each
 * skill's level out of five. Skills with a group are shown under it; the groups keep
 * the order of their first skill, after the skills that have no group.
 *
 * Views also receive $groups: list<array{name: ?string, skills: list<SkillCard>}>,
 * the first one without a name when some skills have no group.
 */
final class SkillsSection extends ProfileCollectionSection
{
    public function key(): string
    {
        return ProfileCollections::SKILLS;
    }

    public function variants(): array
    {
        return ['chips', 'bars'];
    }

    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $data = parent::viewData($content, $binding, $site);

        return [...$data, 'groups' => $this->groups($data['items'])];
    }

    protected function defaultLimit(): int
    {
        return self::MAX_LIMIT;
    }

    protected function items(Locale $locale, ?array $ids, int $limit): array
    {
        return $this->collections->skills($locale, $ids, $limit);
    }

    /**
     * @param  list<object>  $skills
     * @return list<array{name: ?string, skills: list<SkillCard>}>
     */
    private function groups(array $skills): array
    {
        $groups = ['' => ['name' => null, 'skills' => []]];

        foreach ($skills as $skill) {
            if (! $skill instanceof SkillCard) {
                continue;
            }

            $key = $skill->group ?? '';
            $groups[$key] ??= ['name' => $skill->group, 'skills' => []];
            $groups[$key]['skills'][] = $skill;
        }

        return array_values(array_filter($groups, static fn (array $group): bool => $group['skills'] !== []));
    }
}
