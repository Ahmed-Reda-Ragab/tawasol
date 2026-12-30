<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Catalog\Contracts\StarterServices;
use App\Modules\Directory\Contracts\DirectoryEnrollment;
use App\Modules\Directory\DTOs\DirectoryChoice;
use App\Modules\Profile\Contracts\ProfileIntroduction;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Exceptions\PremiumThemeLocked;
use App\Modules\Sites\Exceptions\PublishedWebsiteLimitReached;
use App\Modules\Sites\Exceptions\WebsiteLimitReached;
use App\Modules\Sites\Exceptions\WebsiteNotPublishable;
use App\Modules\Sites\Models\OnboardingProgress;
use App\Modules\Sites\Presets\Presets;
use App\Modules\Sites\Services\PremiumThemes;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\Publication;
use App\Modules\Sites\Services\ThemeRegistry;
use InvalidArgumentException;

/**
 * Saves one step of the onboarding wizard (P2-12) and moves the progress on:
 *
 * - language and preset are kept as answers; a new language choice sends the owner
 *   through the following steps again, and a new preset drops the theme it suggested;
 * - profile writes the name and headline to the profile and up to three services to the
 *   catalog, in the website languages (through their modules' contracts);
 * - theme generates the website from the answers (CreateWebsite) on that theme, or
 *   changes the theme of the website it generated before;
 * - preview only moves on;
 * - publish sets the address and publishes with the usual checks (PublishWebsite),
 *   unless the site online is already up to date, and lists it in the directory when the
 *   owner ticked that;
 * - share finishes the wizard.
 *
 * Each step records onboarding_step_completed with its key, and the last one
 * onboarding_completed.
 */
final class CompleteOnboardingStep
{
    public function __construct(
        private readonly PresetRegistry $presets,
        private readonly ThemeRegistry $themes,
        private readonly CreateWebsite $create,
        private readonly PublishWebsite $publish,
        private readonly Publication $publication,
        private readonly ProfileIntroduction $introduction,
        private readonly ProfileReader $profiles,
        private readonly StarterServices $services,
        private readonly ProductEvents $events,
        private readonly PremiumThemes $premiumThemes,
        private readonly DirectoryEnrollment $directory,
    ) {}

    /**
     * @param  array<string, mixed>  $input  validated UpdateOnboardingRequest data
     *
     * @throws WebsiteLimitReached when the theme step cannot create another website
     * @throws PremiumThemeLocked when the theme step picks a premium theme the plan does not include
     * @throws WebsiteNotPublishable when the publish step is refused by the checks
     * @throws PublishedWebsiteLimitReached when the plan's published websites are all used
     */
    public function handle(OnboardingProgress $progress, OnboardingStep $step, array $input, User $owner): void
    {
        $properties = match ($step) {
            OnboardingStep::Language => $this->language($progress, $input),
            OnboardingStep::Preset => $this->preset($progress, $input),
            OnboardingStep::Profile => $this->profile($progress, $input, $owner),
            OnboardingStep::Theme => $this->theme($progress, $input, $owner),
            OnboardingStep::Preview => [],
            OnboardingStep::Publish => $this->publishWebsite($progress, $input, $owner),
            OnboardingStep::Share => [],
        };

        $next = $step->next();

        if ($next !== null) {
            $progress->reach($next);
        } else {
            $progress->completed_at = now();
        }

        $progress->save();

        $this->events->record(ProductEvents::ONBOARDING_STEP_COMPLETED, [
            'step' => $step->value,
            'website_id' => $progress->website_id,
            ...$properties,
        ]);

        if ($progress->isFinished()) {
            $this->events->record(ProductEvents::ONBOARDING_COMPLETED, [
                'website_id' => $progress->website_id,
                'preset' => $progress->choice('preset'),
                'theme' => $progress->website?->template_key,
                'languages' => $progress->choice('languages'),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, scalar|null>
     */
    private function language(OnboardingProgress $progress, array $input): array
    {
        $languages = SiteLanguages::from((string) $input['languages']);
        $previous = $progress->languages();

        if ($previous !== null && $previous !== $languages) {
            $progress->step = OnboardingStep::Language;
        }

        $progress->choose(['languages' => $languages->value]);

        return ['languages' => $languages->value];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, scalar|null>
     */
    private function preset(OnboardingProgress $progress, array $input): array
    {
        $preset = (string) $input['preset'];

        if ($progress->choice('preset') !== $preset) {
            $progress->choose(['preset' => $preset, 'theme' => null]);
        }

        return ['preset' => $preset];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, scalar|null>
     */
    private function profile(OnboardingProgress $progress, array $input, User $owner): array
    {
        $codes = array_map(static fn (Locale $locale): string => $locale->value, $this->locales($progress));
        $only = static fn (mixed $values): array => array_intersect_key(is_array($values) ? $values : [], array_flip($codes));

        $this->introduction->introduce($owner, $only($input['name'] ?? null), $only($input['headline'] ?? null));

        /** @var list<string> $previous */
        $previous = $progress->choice('services') ?? [];
        $rows = is_array($input['services'] ?? null) ? array_values($input['services']) : [];
        $ids = $this->services->save(array_map($only, $rows), $previous);

        $progress->choose(['services' => $ids]);

        return ['services' => count($ids)];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, scalar|null>
     *
     * @throws WebsiteLimitReached
     * @throws PremiumThemeLocked
     */
    private function theme(OnboardingProgress $progress, array $input, User $owner): array
    {
        $chosen = $this->themes->findOrDefault((string) $input['theme']);
        $this->premiumThemes->ensureCanChoose($chosen, $progress->website);
        $theme = $chosen->key;
        $progress->choose(['theme' => $theme]);

        $website = $progress->website;

        if ($website !== null) {
            $website->update(['template_key' => $theme]);

            return ['theme' => $theme];
        }

        $preset = $this->presets->find((string) $progress->choice('preset'))
            ?? $this->presets->find(Presets::FREELANCER)
            ?? throw new InvalidArgumentException('No preset is registered.');
        $locales = $this->locales($progress);
        $name = $this->profiles->current($locales[0])->name ?? $owner->name;

        $website = $this->create->handle(mb_substr(trim($name) !== '' ? $name : $owner->name, 0, 120), $preset, $locales, $theme);

        $progress->website()->associate($website);

        return ['theme' => $theme];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, scalar|null>
     *
     * @throws WebsiteNotPublishable
     * @throws PublishedWebsiteLimitReached
     */
    private function publishWebsite(OnboardingProgress $progress, array $input, User $owner): array
    {
        $website = $progress->website ?? throw new InvalidArgumentException('The onboarding website is missing.');
        $slug = (string) $input['slug'];

        if ($website->slug !== $slug) {
            $website->update(['slug' => $slug]);
        }

        $state = $this->publication->state($website, $owner, withChecks: false);

        if (! $state->isLive || $state->hasUnpublishedChanges) {
            $this->publish->handle($website, $owner);
        }

        if (! ($input['directory'] ?? false)) {
            return [];
        }

        $governorate = $input['directory_governorate'] ?? null;

        // Someone who names no place works with clients anywhere.
        return ['directory' => $this->directory->join($website->id, new DirectoryChoice((string) $input['directory_category'], $governorate, worksOnline: $governorate === null))];
    }

    /**
     * The website languages chosen on the first step, its default first.
     *
     * @return list<Locale>
     */
    private function locales(OnboardingProgress $progress): array
    {
        return ($progress->languages() ?? SiteLanguages::Arabic)->locales();
    }
}
