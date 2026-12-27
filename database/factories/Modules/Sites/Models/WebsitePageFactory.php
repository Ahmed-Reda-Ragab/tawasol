<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sites\Models;

use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The home page of a new website. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<WebsitePage>
 */
class WebsitePageFactory extends Factory
{
    /** @var class-string<WebsitePage> */
    protected $model = WebsitePage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'website_id' => Website::factory(),
            'key' => WebsitePage::HOME,
            'sort_order' => 1,
            'is_visible' => true,
        ];
    }
}
