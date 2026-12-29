<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Profile\Models;

use App\Modules\Profile\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bilingual skill at level 4 of 5, in no group. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    /** @var class-string<Skill> */
    protected $model = Skill::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => 'تصميم الشعارات', 'en' => 'Logo design'],
            'level' => 4,
            'group' => null,
            'sort_order' => 0,
        ];
    }

    /**
     * Written in one language only.
     */
    public function onlyIn(string $locale): static
    {
        return $this->state(fn (array $attributes): array => ['name' => [$locale => $attributes['name'][$locale]]]);
    }
}
