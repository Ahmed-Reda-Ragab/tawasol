<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sites\Models;

use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Version 1 of a website with an empty Arabic page. Real versions come from
 * PublishWebsite; use this only where the snapshot's content does not matter.
 * Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<WebsiteVersion>
 */
class WebsiteVersionFactory extends Factory
{
    /** @var class-string<WebsiteVersion> */
    protected $model = WebsiteVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $snapshot = [
            'snapshot_version' => 1,
            'name' => 'Website',
            'template_key' => 'minimal',
            'style' => [],
            'default_locale' => 'ar',
            'locales' => ['ar'],
            'seo' => [],
            'settings' => [],
            'pages' => [],
            'images' => [],
            'form_schemas' => [],
        ];

        return [
            'website_id' => Website::factory(),
            'number' => 1,
            'snapshot' => $snapshot,
            'content_hash' => hash('sha256', (string) json_encode($snapshot)),
            'published_at' => now(),
        ];
    }

    /**
     * A snapshot that shows these library images.
     *
     * @param  list<string>  $uuids
     */
    public function showingImages(array $uuids): static
    {
        return $this->state(fn (array $attributes): array => [
            'snapshot' => [...$attributes['snapshot'], 'images' => $uuids],
        ]);
    }
}
