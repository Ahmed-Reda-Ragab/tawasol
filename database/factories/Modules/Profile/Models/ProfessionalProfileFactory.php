<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Profile\Models;

use App\Modules\Profile\Models\ProfessionalProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A filled-in bilingual profile. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<ProfessionalProfile>
 */
class ProfessionalProfileFactory extends Factory
{
    /** @var class-string<ProfessionalProfile> */
    protected $model = ProfessionalProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ['ar' => 'سارة منصور', 'en' => 'Sara Mansour'],
            'headline' => ['ar' => 'مصممة هويات بصرية', 'en' => 'Brand identity designer'],
            'bio' => [
                'ar' => 'أساعد الشركات الناشئة على بناء هوية بصرية واضحة ومتسقة.',
                'en' => 'I help startups build a clear, consistent visual identity.',
            ],
            'location' => ['ar' => 'القاهرة، مصر', 'en' => 'Cairo, Egypt'],
            'public_email' => fake()->safeEmail(),
            'public_phone' => '+20 100 123 4567',
            'social_links' => [],
        ];
    }

    /**
     * Written in one language only.
     */
    public function onlyIn(string $locale): static
    {
        return $this->state(fn (array $attributes): array => collect(['name', 'headline', 'bio', 'location'])
            ->mapWithKeys(fn (string $field): array => [$field => [$locale => $attributes[$field][$locale]]])
            ->all());
    }
}
