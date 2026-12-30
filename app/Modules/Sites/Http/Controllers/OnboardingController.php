<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Contracts\StarterServices;
use App\Modules\Directory\Contracts\DirectoryEnrollment;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\Actions\CompleteOnboardingStep;
use App\Modules\Sites\Actions\SkipOnboarding;
use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Exceptions\PremiumThemeLocked;
use App\Modules\Sites\Exceptions\PublishedWebsiteLimitReached;
use App\Modules\Sites\Exceptions\WebsiteLimitReached;
use App\Modules\Sites\Exceptions\WebsiteNotPublishable;
use App\Modules\Sites\Http\Requests\UpdateOnboardingRequest;
use App\Modules\Sites\Models\OnboardingProgress;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Presets\Presets;
use App\Modules\Sites\Services\OnboardingWizard;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\Publication;
use App\Modules\Sites\Services\ShareKits;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The onboarding wizard (P2-12), one step at a time: index resumes on the right step,
 * show draws a step, update saves it and moves on, destroy skips the wizard for the
 * dashboard. Plain forms, so it works without JavaScript.
 *
 * A workspace that has a website the wizard did not make, or that finished it, is sent to
 * its websites instead. A step that cannot be opened yet (or any more) leads back to the
 * step to resume.
 */
class OnboardingController extends Controller
{
    public function index(OnboardingWizard $wizard): RedirectResponse
    {
        Gate::authorize('create', Website::class);

        $progress = $wizard->find();

        if (! $wizard->isOffered($progress)) {
            return $this->leave($progress);
        }

        $progress ??= $wizard->open();

        return to_route('onboarding.show', $wizard->resumeAt($progress));
    }

    public function show(Request $request, OnboardingStep $step, OnboardingWizard $wizard): View|RedirectResponse
    {
        Gate::authorize('create', Website::class);

        $progress = $wizard->find();

        if (! $wizard->isOffered($progress)) {
            return $this->leave($progress);
        }

        $progress ??= $wizard->open();

        if (! $wizard->canOpen($progress, $step)) {
            return to_route('onboarding.show', $wizard->resumeAt($progress));
        }

        if ($progress->website !== null) {
            Gate::authorize('update', $progress->website);
        }

        /** @var User $owner */
        $owner = $request->user();

        return view('onboarding.show', [
            'progress' => $progress,
            'step' => $step,
            'steps' => OnboardingStep::cases(),
            'openable' => array_values(array_filter(OnboardingStep::cases(), static fn (OnboardingStep $other): bool => $wizard->canOpen($progress, $other))),
            'furthest' => $wizard->resumeAt($progress),
            'back' => $wizard->back($progress, $step),
            'website' => $progress->website,
            ...$this->stepData($progress, $step, $owner),
        ]);
    }

    public function update(UpdateOnboardingRequest $request, OnboardingStep $step, OnboardingWizard $wizard, CompleteOnboardingStep $complete): RedirectResponse
    {
        Gate::authorize('create', Website::class);

        $progress = $wizard->find();

        if (! $wizard->isOffered($progress)) {
            return $this->leave($progress);
        }

        $progress ??= $wizard->open();

        if (! $wizard->canOpen($progress, $step)) {
            return to_route('onboarding.show', $wizard->resumeAt($progress));
        }

        if ($progress->website !== null) {
            Gate::authorize('update', $progress->website);
        }

        /** @var User $owner */
        $owner = $request->user();

        try {
            $complete->handle($progress, $step, $request->validated(), $owner);
        } catch (WebsiteLimitReached) {
            return to_route('websites.index')->with('error', __('websites.limit_reached'))->with('upgrade', 'websites.max');
        } catch (PremiumThemeLocked) {
            return to_route('onboarding.show', $step)->with('error', __('websites.themes_page.locked_error'))->with('upgrade', 'templates.premium');
        } catch (PublishedWebsiteLimitReached) {
            return to_route('onboarding.show', $step)->with('error', __('publishing.status.limit_reached'))->with('upgrade', 'websites.published.max');
        } catch (WebsiteNotPublishable $exception) {
            return to_route('onboarding.show', $step)->with('error', $exception->report === null
                ? __('publishing.status.suspended')
                : trans_choice('publishing.status.blocked', count($exception->report->blocking())));
        }

        if ($progress->isFinished() && $progress->website !== null) {
            return to_route('websites.show', $progress->website)->with('status', __('onboarding.status.finished'));
        }

        return to_route('onboarding.show', $step->next() ?? $step);
    }

    public function destroy(OnboardingWizard $wizard, SkipOnboarding $skip): RedirectResponse
    {
        Gate::authorize('create', Website::class);

        $progress = $wizard->find();

        if ($progress !== null && $wizard->isOffered($progress)) {
            $skip->handle($progress);
        }

        return to_route('dashboard')->with('status', __('onboarding.status.skipped'));
    }

    /**
     * Where a workspace goes when the wizard is not for it: its website once finished,
     * else the list of its websites.
     */
    private function leave(?OnboardingProgress $progress): RedirectResponse
    {
        if ($progress?->isFinished() && $progress->website !== null) {
            return to_route('websites.show', $progress->website);
        }

        return to_route('websites.index')->with('status', __('onboarding.status.has_website'));
    }

    /**
     * What the step's form needs.
     *
     * @return array<string, mixed>
     */
    private function stepData(OnboardingProgress $progress, OnboardingStep $step, User $owner): array
    {
        $presets = app(PresetRegistry::class);
        $preset = $presets->find((string) $progress->choice('preset')) ?? $presets->find(Presets::FREELANCER);
        $languages = $progress->languages() ?? SiteLanguages::startingWith(app(CurrentWorkspace::class)->require()->defaultLocale);

        return match ($step) {
            OnboardingStep::Language => [
                'languages' => SiteLanguages::cases(),
                'chosen' => $languages->value,
            ],
            OnboardingStep::Preset => [
                'presets' => $presets->all(),
                'chosen' => $preset?->key,
            ],
            OnboardingStep::Profile => $this->profileData($progress, $languages->locales(), $owner),
            OnboardingStep::Theme => [
                'themes' => app(ThemeRegistry::class)->all(),
                'chosen' => $progress->choice('theme') ?? $preset?->template,
                'suggested' => $preset?->template,
            ],
            OnboardingStep::Preview => [],
            OnboardingStep::Publish => [
                'publication' => $progress->website !== null ? app(Publication::class)->state($progress->website, $owner) : null,
                'address' => SiteAddress::around(),
                'slug' => $progress->website !== null ? $this->suggestedSlug($progress->website) : null,
                'directory' => app(DirectoryEnrollment::class),
            ],
            OnboardingStep::Share => [
                'share' => $progress->website !== null ? app(ShareKits::class)->for($progress->website) : null,
            ],
        };
    }

    /**
     * The name and headline in each website language, from the profile (the owner's name
     * when there is none yet), and the services the wizard saved before.
     *
     * @param  list<Locale>  $locales
     * @return array<string, mixed>
     */
    private function profileData(OnboardingProgress $progress, array $locales, User $owner): array
    {
        $profiles = app(ProfileReader::class);
        $names = [];
        $headlines = [];

        foreach ($locales as $locale) {
            $card = $profiles->current($locale);
            $names[$locale->value] = $card->name ?? ($locale === $locales[0] ? $owner->name : null);
            $headlines[$locale->value] = $card?->headline;
        }

        /** @var list<string> $ids */
        $ids = $progress->choice('services') ?? [];

        return [
            'locales' => $locales,
            'names' => $names,
            'headlines' => $headlines,
            'services' => app(StarterServices::class)->names($ids),
            'maxServices' => UpdateOnboardingRequest::MAX_SERVICES,
        ];
    }

    /**
     * The website's address, or one made from the owner's name while it still has the
     * temporary one CreateWebsite gave, when that name makes a free, usable address.
     */
    private function suggestedSlug(Website $website): string
    {
        if (! SiteAddress::isProvisional($website->slug)) {
            return $website->slug;
        }

        $english = app(ProfileReader::class)->current(Locale::English);
        $suggestion = Str::of(Str::slug($english->name ?? $website->name))->limit(40, '')->trim('-')->toString();
        $taken = Website::withoutWorkspaceScope()->withTrashed()->where('slug', $suggestion)->exists();

        return SiteAddress::isUsable($suggestion) && ! $taken ? $suggestion : $website->slug;
    }
}
