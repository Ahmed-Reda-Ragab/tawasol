<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Contracts\OnboardingStatus;
use App\Modules\Sites\DTOs\OnboardingState;
use App\Modules\Sites\Enums\OnboardingStep;

/**
 * Reads through the workspace scope. Never opens the wizard: only visiting it does.
 */
final class EloquentOnboardingStatus implements OnboardingStatus
{
    public function __construct(private readonly OnboardingWizard $wizard) {}

    public function pending(): ?OnboardingState
    {
        $progress = $this->wizard->find();

        if (! $this->wizard->isOffered($progress)) {
            return null;
        }

        $step = $progress !== null ? $this->wizard->resumeAt($progress) : OnboardingStep::first();

        return new OnboardingState(
            step: $step->value,
            stepLabel: $step->label(),
            stepNumber: $step->number(),
            stepCount: count(OnboardingStep::cases()),
            started: $progress !== null,
        );
    }
}
