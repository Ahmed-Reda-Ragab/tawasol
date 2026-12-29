<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\Models\PageSection;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;

/**
 * Whether a section has its required text in a language: its content there passes the
 * type's rules. One answer for the pre-publish checks (PublishChecks: incomplete_section in
 * the default language, missing_translation in the others) and for the editor's section
 * list, which marks each section with the languages it is incomplete in (P2-09).
 */
final class SectionCompleteness
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly ValidationFactory $validation,
    ) {}

    /**
     * The label of the first field whose content in this language fails the type's rules, or null.
     */
    public function firstIncompleteField(SectionType $type, PageSection $section, Locale $locale): ?string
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
     * The languages, of $locales, the section misses required text in. None for a section
     * the site cannot show (an unknown type, variant or a newer schema): the checks report
     * that on its own.
     *
     * @param  list<Locale>  $locales
     * @return list<Locale>
     */
    public function incompleteLanguages(PageSection $section, array $locales): array
    {
        $type = $this->registry->find($section->type);

        if (! $type instanceof SectionType || ! in_array($section->variant, $type->variants(), true) || $section->schema_version > $type->schemaVersion()) {
            return [];
        }

        return array_values(array_filter(
            $locales,
            fn (Locale $locale): bool => $this->firstIncompleteField($type, $section, $locale) !== null,
        ));
    }
}
