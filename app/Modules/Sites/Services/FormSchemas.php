<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Sections\FormSectionType;
use InvalidArgumentException;

/**
 * The form schemas of a website's form sections (plan §6.2, D16).
 *
 * - Publishing stores forPublishing() as website_versions.snapshot.form_schemas.
 * - A published page calls usePublished() with that map before rendering, so every form is
 *   drawn from exactly the schema the public endpoint validates against (the live catalog
 *   may have changed since). The draft preview builds each schema from the section itself.
 *
 * Scoped: the published map lives for one request (or one queued job).
 */
final class FormSchemas
{
    /** @var array<string, FormSchema> */
    private array $published = [];

    public function __construct(private readonly SectionRegistry $registry) {}

    /**
     * The section's schema in the given languages, or null when it is not a form section.
     *
     * @param  list<Locale>  $locales  the website's languages, its default first
     */
    public function forSection(PageSection $section, array $locales): ?FormSchema
    {
        $type = $this->registry->find($section->type);

        if (! $type instanceof FormSectionType || $locales === []) {
            return null;
        }

        $content = [];

        foreach ($locales as $locale) {
            $values = $section->contentFor($locale->value);
            $content[$locale->value] = $section->schema_version < $type->schemaVersion()
                ? $type->upgrade($values, $section->schema_version)
                : $values;
        }

        return $type->schema($content, $section->settings ?? [], $locales, (string) $section->id);
    }

    /**
     * The snapshot's form_schemas map: sectionId => FormSchema::toArray(), for every
     * visible form section of the page.
     *
     * @param  iterable<PageSection>  $sections
     * @param  list<Locale>  $locales  the website's languages, its default first
     * @return array<string, array<string, mixed>>
     */
    public function forPublishing(iterable $sections, array $locales): array
    {
        $schemas = [];

        foreach ($sections as $section) {
            $schema = $section->is_visible ? $this->forSection($section, $locales) : null;

            if ($schema !== null) {
                $schemas[$schema->sectionId] = $schema->toArray();
            }
        }

        return $schemas;
    }

    /**
     * Draw the forms of this request's page from a published snapshot's form_schemas.
     * Malformed entries are skipped (their section then builds its schema itself).
     *
     * @param  array<array-key, mixed>  $formSchemas  sectionId => FormSchema::toArray()
     */
    public function usePublished(array $formSchemas): void
    {
        $this->published = [];

        foreach ($formSchemas as $sectionId => $data) {
            if (! is_string($sectionId) || ! is_array($data)) {
                continue;
            }

            try {
                $this->published[$sectionId] = FormSchema::fromArray($data);
            } catch (InvalidArgumentException) {
                continue;
            }
        }
    }

    /**
     * The schema a page draws a form section with: the published one when the page uses a
     * snapshot, else one built from the section in the page language first, then the
     * section's other languages.
     */
    public function forPage(PageSection $section, SiteContext $site): ?FormSchema
    {
        if (isset($this->published[(string) $section->id])) {
            return $this->published[(string) $section->id];
        }

        $locales = [$site->locale];

        foreach (array_keys($section->content ?? []) as $code) {
            $locale = Locale::tryFrom((string) $code);

            if ($locale !== null && $locale !== $site->locale) {
                $locales[] = $locale;
            }
        }

        return $this->forSection($section, $locales);
    }
}
