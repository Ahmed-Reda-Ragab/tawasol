<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sites\Models;

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\WebsitePage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A visible hero section on a home page. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<PageSection>
 */
class PageSectionFactory extends Factory
{
    /** @var class-string<PageSection> */
    protected $model = PageSection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page_id' => WebsitePage::factory(),
            'website_id' => fn (array $attributes): string => WebsitePage::query()->findOrFail($attributes['page_id'])->website_id,
            'type' => 'hero',
            'variant' => 'centered',
            'schema_version' => 1,
            'content' => ['ar' => ['title' => 'مرحبًا']],
            'is_visible' => true,
            'sort_order' => 1,
        ];
    }
}
