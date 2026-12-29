<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Profile\Models;

use App\Modules\Profile\Models\Education;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bilingual degree studied from 2012 to 2016. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Education>
 */
class EducationFactory extends Factory
{
    /** @var class-string<Education> */
    protected $model = Education::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'degree' => ['ar' => 'بكالوريوس الفنون الجميلة', 'en' => 'Bachelor of Fine Arts'],
            'institution' => ['ar' => 'جامعة حلوان', 'en' => 'Helwan University'],
            'field' => ['ar' => 'التصميم الجرافيكي', 'en' => 'Graphic design'],
            'description' => null,
            'start_year' => 2012,
            'end_year' => 2016,
            'sort_order' => 0,
        ];
    }

    /**
     * Written in one language only.
     */
    public function onlyIn(string $locale): static
    {
        return $this->state(fn (array $attributes): array => collect(['degree', 'institution', 'field'])
            ->mapWithKeys(fn (string $field): array => [$field => [$locale => $attributes[$field][$locale]]])
            ->all());
    }
}
