<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Profile\Models;

use App\Modules\Profile\Models\Experience;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A current bilingual role, started in March 2021. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Experience>
 */
class ExperienceFactory extends Factory
{
    /** @var class-string<Experience> */
    protected $model = Experience::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role' => ['ar' => 'مصممة هويات أولى', 'en' => 'Senior brand designer'],
            'organization' => ['ar' => 'استوديو النيل', 'en' => 'Nile Studio'],
            'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
            'description' => ['ar' => 'أقود فريق التصميم في مشروعات الهوية.', 'en' => 'I lead the design team on identity projects.'],
            'start_year' => 2021,
            'start_month' => 3,
            'end_year' => null,
            'end_month' => null,
            'is_current' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * Ended in the given month.
     */
    public function ended(int $year = 2023, int $month = 6): static
    {
        return $this->state(['is_current' => false, 'end_year' => $year, 'end_month' => $month]);
    }

    /**
     * Written in one language only.
     */
    public function onlyIn(string $locale): static
    {
        return $this->state(fn (array $attributes): array => collect(['role', 'organization', 'location', 'description'])
            ->mapWithKeys(fn (string $field): array => [$field => [$locale => $attributes[$field][$locale]]])
            ->all());
    }
}
