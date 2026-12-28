<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\DTOs\ProfileCard;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\PublishProblem;
use App\Modules\Sites\DTOs\PublishReport;
use App\Modules\Sites\DTOs\RenderedSection;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;

/**
 * The pre-publish checks (plan §5.8, P1-09), run on the draft inside its workspace.
 *
 * Blocking: an address visitors can use, a verified email for the publisher (§13),
 * at least one visible section that shows something, a heading (a hero or a section
 * title), and every visible section's required fields in the default language.
 *
 * Warnings: other languages missing required text, sections the site cannot show,
 * same-page links (#services) to a section that does not render, no way to get in
 * touch, and the temporary address CreateWebsite gave.
 */
final class PublishChecks
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly SectionRenderer $renderer,
        private readonly SectionLabels $labels,
        private readonly ProfileReader $profiles,
        private readonly ValidationFactory $validation,
    ) {}

    public function run(Website $website, ?User $publisher = null): PublishReport
    {
        $default = $website->default_locale;
        $profile = $this->profiles->current($default);
        $sections = $this->visibleSections($website);
        $rendered = $this->renderer->renderSections($website->template_key, $sections, new SiteContext($default, $profile));

        $problems = [];

        if (! SiteAddress::isUsable($website->slug)) {
            $problems[] = $this->blocking('slug');
        }

        if ($publisher !== null && ! $publisher->hasVerifiedEmail()) {
            $problems[] = $this->blocking('email_unverified');
        }

        if ($rendered === []) {
            $problems[] = $this->blocking('no_sections');
        } elseif (! $this->hasHeading($sections, $default, $profile)) {
            $problems[] = $this->blocking('no_heading');
        }

        $warnings = [];

        foreach ($sections as $section) {
            [$sectionProblems, $sectionWarnings] = $this->checkSection($section, $website);
            $problems = [...$problems, ...$sectionProblems];
            $warnings = [...$warnings, ...$sectionWarnings];
        }

        $warnings = [...$warnings, ...$this->brokenLinks($rendered)];

        if (! $this->canBeReached($rendered, $profile)) {
            $warnings[] = $this->warning('no_contact');
        }

        if (SiteAddress::isProvisional($website->slug)) {
            $warnings[] = $this->warning('provisional_address', ['address' => SiteAddress::host($website->slug)]);
        }

        return new PublishReport([...$problems, ...$warnings]);
    }

    /**
     * The visible sections of the visible pages, in page order.
     *
     * @return list<PageSection>
     */
    private function visibleSections(Website $website): array
    {
        return $website->pages()
            ->with('sections')
            ->where('is_visible', true)
            ->get()
            ->flatMap(static fn (WebsitePage $page): array => $page->sections
                ->filter(static fn (PageSection $section): bool => $section->is_visible)
                ->values()
                ->all())
            ->values()
            ->all();
    }

    /**
     * A visible hero, with its own title or the profile's name, or any visible section with a title.
     *
     * @param  list<PageSection>  $sections
     */
    private function hasHeading(array $sections, Locale $default, ?ProfileCard $profile): bool
    {
        foreach ($sections as $section) {
            $title = $section->contentFor($default->value)['title'] ?? null;

            if (is_string($title) && trim(strip_tags($title)) !== '') {
                return true;
            }

            if ($section->type === 'hero' && filled($profile?->name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Blocking when the default language misses required content; a warning per other
     * language that does, and for a section the site cannot show.
     *
     * @return array{0: list<PublishProblem>, 1: list<PublishProblem>}
     */
    private function checkSection(PageSection $section, Website $website): array
    {
        $type = $this->registry->find($section->type);
        $default = $website->default_locale;

        if (! $type instanceof SectionType || ! in_array($section->variant, $type->variants(), true) || $section->schema_version > $type->schemaVersion()) {
            return [[], [$this->warning('unknown_section', ['section' => $this->labels->typeName($section->type)], $section)]];
        }

        $problems = [];
        $warnings = [];

        foreach ($website->languages() as $locale) {
            $field = $this->firstIncompleteField($type, $section, $locale);

            if ($field === null) {
                continue;
            }

            $replace = [
                'section' => $this->labels->sectionName($section, $default),
                'field' => $field,
                'language' => $locale->nativeName(),
            ];

            if ($locale === $default) {
                $problems[] = $this->blocking('incomplete_section', $replace, $section);
            } else {
                $warnings[] = $this->warning('missing_translation', $replace, $section);
            }
        }

        return [$problems, $warnings];
    }

    /**
     * The label of the first field whose content in this language fails the type's rules, or null.
     */
    private function firstIncompleteField(SectionType $type, PageSection $section, Locale $locale): ?string
    {
        $content = $section->contentFor($locale->value);

        if ($section->schema_version < $type->schemaVersion()) {
            $content = $type->upgrade($content, $section->schema_version);
        }

        $validator = $this->validation->make($content, $type->rules());

        if (! $validator->fails()) {
            return null;
        }

        $key = explode('.', (string) array_key_first($validator->errors()->messages()))[0];

        foreach ($type->fields() as $field) {
            if ($field->key === $key) {
                return __($field->label);
            }
        }

        return $key;
    }

    /**
     * A warning for every same-page link (#services) on the rendered page, in the default
     * language, whose target is not on it: a button to a section that is hidden, deleted or
     * renders nothing. "#top" is the theme layout's own anchor.
     *
     * @param  list<RenderedSection>  $rendered
     * @return list<PublishProblem>
     */
    private function brokenLinks(array $rendered): array
    {
        $html = implode('', array_map(static fn (RenderedSection $section): string => $section->html->toHtml(), $rendered));
        preg_match_all('/\sid="([^"]+)"/', $html, $ids);
        $targets = ['top', ...$ids[1]];
        $warnings = [];

        foreach ($rendered as $section) {
            preg_match_all('/\shref="#([^"]+)"/', $section->html->toHtml(), $links);

            foreach (array_unique($links[1]) as $target) {
                if (! in_array($target, $targets, true)) {
                    $warnings[] = $this->warning('broken_link', [
                        'link' => '#'.$target,
                        'section' => $this->labels->typeName($section->type),
                    ]);
                }
            }
        }

        return $warnings;
    }

    /**
     * A contact section shows, or the profile gives a public email or phone.
     *
     * @param  list<RenderedSection>  $rendered
     */
    private function canBeReached(array $rendered, ?ProfileCard $profile): bool
    {
        foreach ($rendered as $section) {
            if ($section->type === 'contact') {
                return true;
            }
        }

        return filled($profile?->publicEmail) || filled($profile?->publicPhone);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function blocking(string $code, array $replace = [], ?PageSection $section = null): PublishProblem
    {
        return new PublishProblem($code, __('publishing.checks.'.$code, $replace), true, $section?->id);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function warning(string $code, array $replace = [], ?PageSection $section = null): PublishProblem
    {
        return new PublishProblem($code, __('publishing.checks.'.$code, $replace), false, $section?->id);
    }
}
