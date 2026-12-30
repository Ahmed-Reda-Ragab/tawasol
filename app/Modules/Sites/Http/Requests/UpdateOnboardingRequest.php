<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Requests;

use App\Enums\Locale;
use App\Modules\Directory\Contracts\DirectoryEnrollment;
use App\Modules\Sites\Enums\OnboardingStep;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\OnboardingProgress;
use App\Modules\Sites\Rules\WebsiteSlug;
use App\Modules\Sites\Services\OnboardingWizard;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Support\Localization\Translations;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * One step of the onboarding wizard (P2-12), validated for the step in the URL:
 *
 * - language: one of the website language choices;
 * - preset: a registered preset;
 * - profile: the name and headline, required in the website's first language, and up to
 *   three services, each named at least in that language;
 * - theme: a registered theme;
 * - publish: an address the owner may take and, when they tick it, their place in the directory;
 * - preview and share: nothing.
 */
class UpdateOnboardingRequest extends FormRequest
{
    public const int MAX_SERVICES = 3;

    /**
     * Authorization is the policy check in OnboardingController.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->step()) {
            OnboardingStep::Language => ['languages' => ['required', Rule::enum(SiteLanguages::class)]],
            OnboardingStep::Preset => ['preset' => ['required', 'string', Rule::in(array_keys(app(PresetRegistry::class)->all()))]],
            OnboardingStep::Profile => $this->profileRules(),
            OnboardingStep::Theme => ['theme' => ['required', 'string', Rule::in(array_keys(app(ThemeRegistry::class)->all()))]],
            OnboardingStep::Publish => $this->publishRules(),
            OnboardingStep::Preview, OnboardingStep::Share => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            'languages' => __('websites.fields.languages'),
            'preset' => __('websites.fields.preset'),
            'theme' => __('websites.show.theme'),
            'slug' => __('publishing.fields.slug'),
            'directory_category' => __('directory.fields.category'),
            'directory_governorate' => __('directory.fields.governorate'),
            ...Translations::attributes('name', __('onboarding.fields.name')),
            ...Translations::attributes('headline', __('onboarding.fields.headline')),
        ];

        foreach (Locale::cases() as $locale) {
            $attributes["services.*.{$locale->value}"] = __('onboarding.fields.service_in', ['language' => $locale->nativeName()]);
        }

        return $attributes;
    }

    public function step(): OnboardingStep
    {
        $step = $this->route('step');

        return $step instanceof OnboardingStep ? $step : OnboardingStep::from((string) $step);
    }

    /**
     * Addresses are lowercase without surrounding spaces, and service rows left empty are
     * not services.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug'))) {
            $this->merge(['slug' => Str::lower(trim($this->input('slug')))]);
        }

        $services = $this->input('services');

        if (is_array($services)) {
            $this->merge(['services' => array_values(array_filter(
                $services,
                static fn (mixed $row): bool => ! is_array($row) || Translations::filled(array_map(static fn (mixed $value): mixed => is_string($value) ? trim($value) : $value, $row)) !== [],
            ))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function publishRules(): array
    {
        $directory = app(DirectoryEnrollment::class);

        return [
            'slug' => ['required', 'string', new WebsiteSlug($this->progress()?->website)],
            'directory' => ['nullable', 'boolean'],
            'directory_category' => ['nullable', 'required_if_accepted:directory', 'string', Rule::in(array_keys($directory->categories()))],
            'directory_governorate' => ['nullable', 'string', Rule::in(array_keys($directory->governorates()))],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function profileRules(): array
    {
        $locales = ($this->progress()?->languages() ?? SiteLanguages::Arabic)->locales();
        $first = $locales[0];

        $rules = [
            ...Translations::rules('name', required: [$first], rules: ['string', 'max:120']),
            ...Translations::rules('headline', required: [$first], rules: ['string', 'max:160']),
            'services' => ['nullable', 'array', 'max:'.self::MAX_SERVICES],
            'services.*' => ['array:'.implode(',', array_map(static fn (Locale $locale): string => $locale->value, Locale::cases()))],
        ];

        foreach (Locale::cases() as $locale) {
            $others = array_map(
                static fn (Locale $other): string => "services.*.{$other->value}",
                array_values(array_filter($locales, static fn (Locale $other): bool => $other !== $first)),
            );

            $rules["services.*.{$locale->value}"] = $locale === $first && $others !== []
                ? ['nullable', 'string', 'max:120', 'required_with:'.implode(',', $others)]
                : ['nullable', 'string', 'max:120'];
        }

        return $rules;
    }

    private function progress(): ?OnboardingProgress
    {
        return app(OnboardingWizard::class)->find();
    }
}
