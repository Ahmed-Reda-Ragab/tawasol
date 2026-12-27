<?php

declare(strict_types=1);

namespace App\Support\Localization;

use App\Enums\Locale;

/**
 * Helpers for translated fields stored as {"ar": …, "en": …} (ADR-008).
 *
 * Forms post translated fields as name[ar], name[en]. These helpers build the
 * per-locale validation rules, keep blank languages out of storage, and tell
 * the dashboard which languages are still missing.
 */
final class Translations
{
    /**
     * Validation rules for one translated field.
     *
     *     Translations::rules('name', required: [Locale::Arabic], rules: ['string', 'max:120'])
     *     // ['name' => ['array:ar,en'], 'name.ar' => ['required', 'string', 'max:120'], 'name.en' => ['nullable', 'string', 'max:120']]
     *
     * Only supported languages are accepted as keys; every other language is optional.
     *
     * @param  list<Locale>  $required
     * @param  list<mixed>  $rules  rules for each language's value
     * @return array<string, list<mixed>>
     */
    public static function rules(string $field, array $required, array $rules): array
    {
        $codes = array_map(static fn (Locale $locale): string => $locale->value, Locale::cases());
        $result = [$field => [count($required) > 0 ? 'required' : 'nullable', 'array:'.implode(',', $codes)]];

        foreach (Locale::cases() as $locale) {
            $presence = in_array($locale, $required, true) ? 'required' : 'nullable';
            $result["{$field}.{$locale->value}"] = [$presence, ...$rules];
        }

        return $result;
    }

    /**
     * Readable names for the per-locale keys in validation messages: "name.en" → "Name (English)".
     *
     * @return array<string, string>
     */
    public static function attributes(string $field, string $label): array
    {
        $names = [];

        foreach (Locale::cases() as $locale) {
            $names["{$field}.{$locale->value}"] = "{$label} ({$locale->nativeName()})";
        }

        return $names;
    }

    /**
     * Supported languages with the given one first, for ordering language tabs.
     *
     * @return list<Locale>
     */
    public static function startingWith(Locale $first): array
    {
        return [$first, ...array_values(array_filter(Locale::cases(), static fn (Locale $locale): bool => $locale !== $first))];
    }

    /**
     * The languages that have a value, without blanks, ready for replaceTranslations().
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, mixed>
     */
    public static function filled(?array $values): array
    {
        return array_filter(
            $values ?? [],
            static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== [],
        );
    }

    /**
     * The given languages in which any of the model's translated attributes is still empty.
     *
     * @param  list<string>  $attributes
     * @param  list<Locale>  $locales
     * @return list<Locale>
     */
    public static function missing(TranslatedContent $model, array $attributes, array $locales): array
    {
        return array_values(array_filter(
            $locales,
            static fn (Locale $locale): bool => collect($attributes)->contains(
                static fn (string $attribute): bool => ! $model->hasTranslation($attribute, $locale->value),
            ),
        ));
    }
}
