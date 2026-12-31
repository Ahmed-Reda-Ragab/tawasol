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
     * Told as a case study, in both languages.
     */
    public function caseStudy(): static
    {
        return $this->state([
            'category' => ['ar' => 'الهوية البصرية', 'en' => 'Branding'],
            'client_industry' => ['ar' => 'المطاعم والمقاهي', 'en' => 'Food and drink'],
            'problem' => ['ar' => 'مقهى جديد لا يعرفه أحد في شارع مزدحم.', 'en' => 'A new café nobody knew on a busy street.'],
            'solution' => ['ar' => 'هوية دافئة تبدأ من الكوب.', 'en' => 'A warm identity that starts from the cup.'],
            'tools' => ['ar' => 'إليستريتور، فوتوشوب', 'en' => 'Illustrator, Photoshop'],
            'result' => ['ar' => 'صار الزوار يصورون الأكواب.', 'en' => 'Visitors started taking photos of the cups.'],
        ]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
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
