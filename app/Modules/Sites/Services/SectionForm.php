<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\Contracts\SectionType;

/**
 * Turns a section type's fields into per-locale form rules, readable attribute
 * names and clean stored content. Fields post as content[ar][title].
 */
final class SectionForm
{
    public const string PREFIX = 'content';

    /**
     * @param  list<Locale>  $locales  the website's languages; each must be complete
     * @return array<string, list<mixed>>
     */
    public function rules(SectionType $type, array $locales): array
    {
        $codes = array_map(static fn (Locale $locale): string => $locale->value, $locales);
        $rules = [self::PREFIX => ['required', 'array:'.implode(',', $codes)]];

        foreach ($codes as $code) {
            $rules[self::PREFIX.'.'.$code] = ['array'];

            foreach ($type->rules() as $key => $fieldRules) {
                $rules[self::PREFIX.".{$code}.{$key}"] = $fieldRules;
            }
        }

        return $rules;
    }

    /**
     * "content.en.title" → "Title (English)".
     *
     * @param  list<Locale>  $locales
     * @return array<string, string>
     */
    public function attributes(SectionType $type, array $locales): array
    {
        $names = [];

        foreach ($locales as $locale) {
            foreach ($type->fields() as $field) {
                $names[self::PREFIX.".{$locale->value}.{$field->key}"] = __($field->label).' ('.$locale->nativeName().')';
            }
        }

        return $names;
    }

    /**
     * Validated content, cleaned per locale; languages the website does not use are dropped.
     *
     * @param  array<string, mixed>  $content
     * @param  list<Locale>  $locales
     * @return array<string, array<string, mixed>>
     */
    public function sanitize(SectionType $type, array $content, array $locales): array
    {
        $clean = [];

        foreach ($locales as $locale) {
            $values = $content[$locale->value] ?? [];
            $clean[$locale->value] = $type->sanitize(is_array($values) ? $values : []);
        }

        return $clean;
    }
}
