<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

use App\Modules\Sites\DTOs\OnboardingState;

/**
 * Where the current workspace stands in the onboarding wizard (P2-12), for the dashboard.
 */
interface OnboardingStatus
{
    /**
     * The step the wizard resumes on, or null when the wizard is not for this workspace:
     * it was finished, or the workspace has a website the wizard did not make.
     */
    public function pending(): ?OnboardingState;
}
