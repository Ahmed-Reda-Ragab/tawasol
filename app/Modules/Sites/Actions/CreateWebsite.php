<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Enums\Locale;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\Preset;
use App\Modules\Sites\Events\WebsiteCreated;
use App\Modules\Sites\Exceptions\WebsiteLimitReached;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Sections\FormSectionType;
use App\Modules\Sites\Sections\ServiceRequestSection;
use App\Modules\Sites\Services\ReadyForms;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SeoDefaults;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a draft website from a preset (P1-06), on the preset's theme or the one the
 * onboarding wizard chose (P2-12): a home page with the preset's sections, each in the
 * layout and with the settings the preset gives it, starting with its demo copy in every
 * website language, and SEO settings generated from the profile (P1-24). The copy is
 * cleaned like an editor save (SectionForm), so shared values match across languages and
 * repeater items get their ids. The preset's ready-made questions join its service request (S28). The preset's website settings come along (appointment
 * requests while the plan includes them, the header button). WebsiteCreated follows the commit.
 */
final class CreateWebsite
{
    public function __construct(
        private readonly SectionRegistry $sections,
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
        private readonly SectionForm $form,
        private readonly SeoDefaults $seo,
        private readonly ReadyForms $readyForms,
    ) {}

    /**
     * @param  list<Locale>  $locales  the website's languages, its default first
     * @param  string|null  $theme  a registered theme key, or null for the preset's own theme
     *
     * @throws WebsiteLimitReached
     */
    public function handle(string $name, Preset $preset, array $locales, ?string $theme = null): Website
    {
        if ($this->entitlements->for($this->current->require())->remaining('websites.max') === 0) {
            throw WebsiteLimitReached::create();
        }

        $appointmentsAllowed = $this->entitlements->for($this->current->require())->allows('appointments.requests');

        return DB::transaction(function () use ($name, $preset, $locales, $theme, $appointmentsAllowed): Website {
            $website = Website::create([
                'name' => $name,
                'slug' => $this->provisionalSlug(),
                'preset_key' => $preset->key,
                'template_key' => $theme ?? $preset->template,
                'default_locale' => $locales[0],
                'locales' => array_map(static fn (Locale $locale): string => $locale->value, $locales),
                'seo' => $this->seo->generate($locales, $name),
                'settings' => $preset->websiteSettings($appointmentsAllowed),
            ]);

            $home = $website->pages()->create([
                'key' => WebsitePage::HOME,
                'title' => collect($locales)->mapWithKeys(static fn (Locale $locale): array => [
                    $locale->value => __('websites.pages.home', [], $locale->value),
                ])->all(),
                'sort_order' => 0,
            ]);

            foreach ($preset->sections as $position => $key) {
                $type = $this->sections->find($key);

                if ($type === null) {
                    continue;
                }

                $section = new PageSection([
                    'type' => $type->key(),
                    'variant' => $preset->variant($type),
                    'schema_version' => $type->schemaVersion(),
                    'content' => $this->form->sanitize($type, collect($locales)->mapWithKeys(fn (Locale $locale): array => [
                        $locale->value => $this->content($preset, $type, $locale),
                    ])->all(), $locales),
                    'binding' => $type->defaultBinding(),
                    'settings' => $preset->settingsFor($type),
                    'is_visible' => true,
                    'sort_order' => ($position + 1) * 10,
                ]);
                $section->website_id = $website->id;
                $section->page_id = $home->id;
                $section->save();
            }

            WebsiteCreated::dispatch($website->id, $website->workspace_id, $preset->key, $website->template_key, $website->locales);

            return $website;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function content(Preset $preset, SectionType $type, Locale $locale): array
    {
        $content = $preset->content($type, $locale);

        if ($preset->readyForm !== null && $type instanceof ServiceRequestSection) {
            $content[FormSectionType::QUESTIONS] = $this->readyForms->questions($preset->readyForm, $locale);
        }

        return $content;
    }

    /**
     * A unique placeholder address; the owner picks the real one when publishing (P1-09).
     */
    private function provisionalSlug(): string
    {
        do {
            $slug = 'site-'.Str::lower(Str::random(8));
        } while (Website::withoutWorkspaceScope()->withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
