<?php

declare(strict_types=1);

namespace App\Modules\Sites\Models;

use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Sites\Models\OnboardingProgressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Where the workspace stands in the onboarding wizard (P2-12): the furthest step it
 * reached, the answers kept until the website is generated, and that website. One per
 * workspace, kept after the wizard is finished or skipped.
 *
 * choices: languages (a SiteLanguages value), preset and theme (keys), services (the ids of
 * the services the profile step created, in order).
 *
 * @property string $id
 * @property string $workspace_id
 * @property OnboardingStep $step
 * @property array{languages?: string, preset?: string, theme?: string, services?: list<string>}|null $choices
 * @property string|null $website_id
 * @property Carbon|null $skipped_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Website|null $website
 */
#[Fillable(['step', 'choices', 'website_id', 'skipped_at', 'completed_at'])]
class OnboardingProgress extends Model
{
    /** @use HasFactory<OnboardingProgressFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    protected $table = 'onboarding_progress';

    /**
     * The generated website, unless it was deleted since.
     *
     * @return BelongsTo<Website, $this>
     */
    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function choice(string $key): mixed
    {
        return $this->choices[$key] ?? null;
    }

    /**
     * @param  array<string, mixed>  $choices
     */
    public function choose(array $choices): void
    {
        $this->choices = [...($this->choices ?? []), ...$choices];
    }

    /**
     * Moves the furthest step reached on to the given one; never back.
     */
    public function reach(OnboardingStep $step): void
    {
        if ($step->isAfter($this->step)) {
            $this->step = $step;
        }
    }

    public function languages(): ?SiteLanguages
    {
        return SiteLanguages::tryFrom((string) $this->choice('languages'));
    }

    public function isFinished(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'step' => OnboardingStep::class,
            'choices' => 'array',
            'skipped_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
