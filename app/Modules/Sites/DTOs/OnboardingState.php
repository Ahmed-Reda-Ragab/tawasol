<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * The onboarding wizard as the dashboard offers it (P2-12): the step it resumes on (an
 * OnboardingStep value and its label), counted from 1, and whether the owner opened it before.
 * route('onboarding.index') resumes it.
 */
final readonly class OnboardingState
{
    public function __construct(
        public string $step,
        public string $stepLabel,
        public int $stepNumber,
        public int $stepCount,
        public bool $started,
    ) {}
}
