<?php

declare(strict_types=1);

namespace Database\Factories\Modules\Sites\Models;

use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Models\OnboardingProgress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A wizard just opened, on its first step. Create it inside a workspace (enterWorkspace()).
 *
 * @extends Factory<OnboardingProgress>
 */
class OnboardingProgressFactory extends Factory
{
    /** @var class-string<OnboardingProgress> */
    protected $model = OnboardingProgress::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'step' => OnboardingStep::first(),
            'choices' => [],
        ];
    }

    /**
     * Arrived at the given step with the answers before it: Arabic and English, the
     * Freelancer preset and the Minimal theme.
     */
    public function at(OnboardingStep $step): static
    {
        return $this->state([
            'step' => $step,
            'choices' => array_filter([
                'languages' => $step->isAfter(OnboardingStep::Language) ? 'ar_en' : null,
                'preset' => $step->isAfter(OnboardingStep::Preset) ? 'freelancer' : null,
                'theme' => $step->isAfter(OnboardingStep::Theme) ? 'minimal' : null,
            ]),
        ]);
    }
}
