<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Profile\Models;

use App\Modules\Profile\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A bilingual project from 2024 with a link and no images. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /** @var class-string<Project> */
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => ['ar' => 'هوية مقهى مختص', 'en' => 'Specialty café identity'],
            'summary' => ['ar' => 'شعار وألوان وتغليف لمقهى جديد.', 'en' => 'Logo, colours and packaging for a new café.'],
            'role' => ['ar' => 'المصممة الرئيسية', 'en' => 'Lead designer'],
            'link' => 'https://example.com/cafe',
            'year' => 2024,
            'sort_order' => 0,
        ];
    }

    /**
     * Written in one language only.
     */
    public function onlyIn(string $locale): static
    {
        return $this->state(fn (array $attributes): array => collect(['title', 'summary', 'role'])
            ->mapWithKeys(fn (string $field): array => [$field => [$locale => $attributes[$field][$locale]]])
            ->all());
    }
}
