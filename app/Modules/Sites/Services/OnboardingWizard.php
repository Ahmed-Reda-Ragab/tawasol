<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Models\OnboardingProgress;
use App\Modules\Sites\Models\Website;

/**
 * The rules of the onboarding wizard (P2-12): who gets it, where it resumes, and which
 * steps can be opened again.
 *
 * - It is for a workspace without a website, or whose website it generated, until it is
 *   finished. Skipping it keeps the progress, so the dashboard can offer to continue.
 * - It resumes on the furthest step reached; the steps after the theme need the generated
 *   website, so they fall back to the theme step when that website was deleted.
 * - Any step up to the furthest one can be opened again, except the language and the
 *   preset once the website exists: it was built from them.
 */
final class OnboardingWizard
{
    public function __construct(private readonly ProductEvents $events) {}

    /**
     * The current workspace's progress, or null when it never opened the wizard.
     */
    public function find(): ?OnboardingProgress
    {
        return OnboardingProgress::query()->with('website')->first();
    }

    /**
     * The current workspace's progress, opened on the first step the first time (recorded
     * as onboarding_started). Safe when two requests race to open it.
     */
    public function open(): OnboardingProgress
    {
        $progress = OnboardingProgress::query()->with('website')->firstOrCreate([], [
            'step' => OnboardingStep::first(),
            'choices' => [],
        ]);

        if ($progress->wasRecentlyCreated) {
            $this->events->record(ProductEvents::ONBOARDING_STARTED);
        }

        return $progress;
    }

    /**
     * Whether the wizard is for this workspace: not finished, and either it generated the
     * website or the workspace has none yet.
     */
    public function isOffered(?OnboardingProgress $progress): bool
    {
        if ($progress?->isFinished()) {
            return false;
        }

        return $progress?->website !== null || ! Website::query()->exists();
    }

    /**
     * The step to show when the owner comes back.
     */
    public function resumeAt(OnboardingProgress $progress): OnboardingStep
    {
        if ($progress->step->needsWebsite() && $progress->website === null) {
            return OnboardingStep::Theme;
        }

        return $progress->step;
    }

    public function canOpen(OnboardingProgress $progress, OnboardingStep $step): bool
    {
        if ($step->isAfter($this->resumeAt($progress))) {
            return false;
        }

        return ! ($step->shapesTheWebsite() && $progress->website !== null);
    }

    /**
     * The step the Back link leads to, or null when there is none to open.
     */
    public function back(OnboardingProgress $progress, OnboardingStep $step): ?OnboardingStep
    {
        $previous = $step->previous();

        return $previous !== null && $this->canOpen($progress, $previous) ? $previous : null;
    }
}
