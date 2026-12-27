<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sites\Models;

use App\Modules\Sites\Models\Website;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A draft Arabic website from the Freelancer preset, without pages. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<Website>
 */
class WebsiteFactory extends Factory
{
    /** @var class-string<Website> */
    protected $model = Website::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'slug' => 'site-'.Str::lower(Str::random(8)),
            'preset_key' => 'freelancer',
            'template_key' => 'minimal',
            'default_locale' => 'ar',
            'locales' => ['ar'],
        ];
    }

    public function inLanguage(string $locale): static
    {
        return $this->state(['default_locale' => $locale, 'locales' => [$locale]]);
    }
}
