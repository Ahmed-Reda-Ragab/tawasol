<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Sites\Models\OnboardingProgress;
use App\Modules\Sites\Services\OnboardingWizard;

/**
 * The owner leaves the onboarding wizard for the dashboard (P2-12). The progress stays, so
 * the dashboard offers to continue on the same step; onboarding_skipped records where.
 */
final class SkipOnboarding
{
    public function __construct(
        private readonly OnboardingWizard $wizard,
        private readonly ProductEvents $events,
    ) {}

    public function handle(OnboardingProgress $progress): void
    {
        $progress->forceFill(['skipped_at' => now()])->save();

        $this->events->record(ProductEvents::ONBOARDING_SKIPPED, [
            'step' => $this->wizard->resumeAt($progress)->value,
            'website_id' => $progress->website_id,
        ]);
    }
}
