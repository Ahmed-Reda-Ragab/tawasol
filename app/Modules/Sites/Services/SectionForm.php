<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\Fields\Field;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Rules\ImageInWebsiteLibrary;
use Illuminate\Support\Str;

/**
 * Turns a section type's fields into per-locale form rules, readable attribute
 * names and clean stored content. Fields post as content[ar][title].
 *
 * The first locale is the website's default language (plan P1-25). Shared
 * fields (Field::translatable() is false) are validated in it only and copied
 * from it into every other language. Repeater lists take its item count, order
 * and item ids in every language.
 *
 * The editor reads two more things from it: the items of a repeater as one list
 * across languages (editorItems) and the empty translations per language
 * (missingTranslations).
 */
final class SectionForm
{
    public const string PREFIX = 'content';

    /**
     * With a website, every image (an image field or the image of a repeater item)
     * must also be in that website's library (P1-26).
     *
     * @param  list<Locale>  $locales  the website's languages, its default first; each must be complete
     * @return array<string, list<mixed>>
     */
    public function rules(SectionType $type, array $locales, ?Website $website = null): array
    {
        $codes = array_map(static fn (Locale $locale): string => $locale->value, $locales);
        $rules = [self::PREFIX => ['required', 'array:'.implode(',', $codes)]];
        $firstLocaleRules = $type->rules();
        $otherLocaleRules = $this->otherLocaleRules($type, $firstLocaleRules);

        if ($website !== null) {
            $firstLocaleRules = $this->withLibraryRule($type, $firstLocaleRules, new ImageInWebsiteLibrary($website));
        }

        foreach ($codes as $index => $code) {
            $rules[self::PREFIX.'.'.$code] = ['array'];

            foreach ($index === 0 ? $firstLocaleRules : $otherLocaleRules as $key => $fieldRules) {
                $rules[self::PREFIX.".{$code}.{$key}"] = $fieldRules;
            }
        }

        return $rules;
    }

    /**
     * "content.en.title" → "Title (English)"; "content.en.items.*.question" →
     * "Question in item 2 (English)". A shared field is entered once, so its name has no language.
     *
     * @param  list<Locale>  $locales
     * @return array<string, string>
     */
    public function attributes(SectionType $type, array $locales): array
    {
        $names = [];

        foreach ($locales as $locale) {
            $language = ' ('.$locale->nativeName().')';

            foreach ($type->fields() as $field) {
                $names[self::PREFIX.".{$locale->value}.{$field->key}"] = __($field->label).($field->translatable() ? $language : '');

                if (! $field instanceof RepeaterField) {
                    continue;
                }

                foreach ($field->fields as $itemField) {
                    $names[self::PREFIX.".{$locale->value}.{$field->key}.*.{$itemField->key}"]
                        = __('sections.item_field', ['field' => __($itemField->label)]).($itemField->translatable() ? $language : '');
                }
            }
        }

        return $names;
    }

    /**
     * Validated content, cleaned per locale; languages the website does not use
     * are dropped. Shared values and repeater lists follow the first locale.
     *
     * @param  array<string, mixed>  $content
     * @param  list<Locale>  $locales  the website's languages, its default first
     * @return array<string, array<string, mixed>>
     */
    public function sanitize(SectionType $type, array $content, array $locales): array
    {
        $clean = [];

        foreach ($locales as $locale) {
            $values = $content[$locale->value] ?? [];
            $clean[$locale->value] = $type->sanitize(is_array($values) ? $values : []);
        }

        $firstCode = array_key_first($clean);

        if ($firstCode === null) {
            return $clean;
        }

        foreach ($type->fields() as $field) {
            if ($field instanceof RepeaterField) {
                $clean = $this->alignItems($field, $clean, $firstCode);
            } elseif (! $field->translatable()) {
                $clean = $this->shareValue($field->key, $clean, $firstCode);
            }
        }

        return $clean;
    }

    /**
     * A repeater's items as the editor shows them: one entry per item of the first
     * locale, in its order, with its id, its shared sub-fields and the translated
     * sub-fields of every locale. Items of other locales are matched as when saving
     * (by id, else by position), and an item without an id gets a new one here, so
     * the editor posts the same id in every language from the first save on.
     *
     * @param  array<string, mixed>  $content  stored content, keyed by locale code
     * @param  list<Locale>  $locales  the website's languages, its default first
     * @return list<array{id: string, shared: array<string, mixed>, translated: array<string, array<string, mixed>>}>
     */
    public function editorItems(RepeaterField $field, array $content, array $locales): array
    {
        if ($locales === []) {
            return [];
        }

        $lists = [];

        foreach ($locales as $locale) {
            $values = $content[$locale->value] ?? [];
            $lists[$locale->value] = [$field->key => $this->itemsOf(is_array($values) ? ($values[$field->key] ?? []) : [])];
        }

        $firstCode = $locales[0]->value;
        $aligned = $this->alignItems($field, $lists, $firstCode);
        $items = [];

        foreach ($aligned[$firstCode][$field->key] as $position => $item) {
            $entry = ['id' => (string) $item[RepeaterField::ID_KEY], 'shared' => [], 'translated' => []];

            foreach ($field->fields as $itemField) {
                if (! $itemField->translatable()) {
                    $entry['shared'][$itemField->key] = $item[$itemField->key];

                    continue;
                }

                foreach ($locales as $locale) {
                    $entry['translated'][$locale->value][$itemField->key] = $aligned[$locale->value][$field->key][$position][$itemField->key] ?? null;
                }
            }

            $items[] = $entry;
        }

        return $items;
    }

    /**
     * How many translated values each locale still lacks: a translated field (or a
     * translated sub-field of a repeater item) counts in a locale where it is empty
     * while it is required, or while another locale has it.
     *
     * @param  array<string, mixed>  $content  stored content, keyed by locale code
     * @param  list<Locale>  $locales  the website's languages, its default first
     * @return array<string, int> locale code => count
     */
    public function missingTranslations(SectionType $type, array $content, array $locales): array
    {
        $missing = array_fill_keys(array_map(static fn (Locale $locale): string => $locale->value, $locales), 0);

        foreach ($type->fields() as $field) {
            if ($field instanceof RepeaterField) {
                foreach ($this->editorItems($field, $content, $locales) as $item) {
                    foreach ($field->fields as $itemField) {
                        if ($itemField->translatable()) {
                            $missing = $this->countMissing($missing, $itemField, array_map(
                                static fn (array $values): mixed => $values[$itemField->key] ?? null,
                                $item['translated'],
                            ));
                        }
                    }
                }
            } elseif ($field->translatable()) {
                $values = [];

                foreach (array_keys($missing) as $code) {
                    $localeContent = $content[$code] ?? [];
                    $values[$code] = is_array($localeContent) ? ($localeContent[$field->key] ?? null) : null;
                }

                $missing = $this->countMissing($missing, $field, $values);
            }
        }

        return $missing;
    }

    /**
     * @param  array<string, int>  $missing
     * @param  array<string, mixed>  $values  locale code => the field's value there
     * @return array<string, int>
     */
    private function countMissing(array $missing, Field $field, array $values): array
    {
        $filled = array_filter($values, static fn (mixed $value): bool => is_scalar($value) && trim(strip_tags((string) $value)) !== '');

        if ($filled === [] && ! $field->required) {
            return $missing;
        }

        foreach (array_keys($missing) as $code) {
            if (! array_key_exists($code, $filled)) {
                $missing[$code]++;
            }
        }

        return $missing;
    }

    /**
     * Adds the library rule to the first locale's rules of every image field,
     * including the image sub-fields of repeater items.
     *
     * @param  array<string, list<mixed>>  $rules
     * @return array<string, list<mixed>>
     */
    private function withLibraryRule(SectionType $type, array $rules, ImageInWebsiteLibrary $rule): array
    {
        foreach ($type->fields() as $field) {
            if ($field instanceof ImageField && isset($rules[$field->key])) {
                $rules[$field->key][] = $rule;
            }

            if (! $field instanceof RepeaterField) {
                continue;
            }

            foreach ($field->fields as $itemField) {
                $key = "{$field->key}.*.{$itemField->key}";

                if ($itemField instanceof ImageField && isset($rules[$key])) {
                    $rules[$key][] = $rule;
                }
            }
        }

        return $rules;
    }

    /**
     * The first locale's rules without the shared values, which other locales
     * may send but which are ignored there. A required repeater is required in
     * the first locale only; its item ids and translated sub-fields are checked
     * in every locale.
     *
     * @param  array<string, list<mixed>>  $rules
     * @return array<string, list<mixed>>
     */
    private function otherLocaleRules(SectionType $type, array $rules): array
    {
        foreach ($type->fields() as $field) {
            if ($field instanceof RepeaterField) {
                $rules[$field->key] = ['nullable', ...$field->valueRules()];

                foreach ($field->fields as $itemField) {
                    if (! $itemField->translatable()) {
                        foreach (array_keys($itemField->rules()) as $key) {
                            unset($rules["{$field->key}.*.{$key}"]);
                        }
                    }
                }
            } elseif (! $field->translatable()) {
                foreach (array_keys($field->rules()) as $key) {
                    unset($rules[$key]);
                }
            }
        }

        return $rules;
    }

    /**
     * Copies the first locale's value into every locale, or removes the key
     * everywhere when the first locale has none.
     *
     * @param  array<string, array<string, mixed>>  $clean
     * @return array<string, array<string, mixed>>
     */
    private function shareValue(string $key, array $clean, string $firstCode): array
    {
        foreach (array_keys($clean) as $code) {
            if (array_key_exists($key, $clean[$firstCode])) {
                $clean[$code][$key] = $clean[$firstCode][$key];
            } else {
                unset($clean[$code][$key]);
            }
        }

        return $clean;
    }

    /**
     * Gives every locale the first locale's items, in its order and with its ids.
     * Another locale's item is matched by id, or by position when it has no id;
     * its translated sub-fields are kept and its shared ones replaced. Items no
     * first-locale item matches are dropped.
     *
     * @param  array<string, array<string, mixed>>  $clean
     * @return array<string, array<string, mixed>>
     */
    private function alignItems(RepeaterField $field, array $clean, string $firstCode): array
    {
        if (! array_key_exists($field->key, $clean[$firstCode])) {
            return $this->shareValue($field->key, $clean, $firstCode);
        }

        $items = [];
        $sentIds = [];
        $takenIds = [];

        foreach ($this->itemsOf($clean[$firstCode][$field->key]) as $item) {
            $sentId = RepeaterField::itemId($item);
            $sentId = $sentId !== null && ! isset($takenIds[$sentId]) ? $sentId : null;
            $id = $sentId ?? $this->newItemId();
            $takenIds[$id] = true;
            $sentIds[] = $sentId;
            $items[] = $this->alignedItem($field, $id, $item, $item);
        }

        foreach (array_keys($clean) as $code) {
            $clean[$code][$field->key] = $code === $firstCode
                ? $items
                : $this->alignedItems($field, $items, $sentIds, $this->itemsOf($clean[$code][$field->key] ?? []));
        }

        return $clean;
    }

    /**
     * @param  list<array<string, mixed>>  $items  the first locale's items, with their final ids
     * @param  list<string|null>  $sentIds  the id each of them was sent with, null when new
     * @param  list<array<string, mixed>>  $ownItems  this locale's items as sent
     * @return list<array<string, mixed>>
     */
    private function alignedItems(RepeaterField $field, array $items, array $sentIds, array $ownItems): array
    {
        $ownById = [];

        foreach ($ownItems as $ownItem) {
            $ownId = RepeaterField::itemId($ownItem);

            if ($ownId !== null && ! isset($ownById[$ownId])) {
                $ownById[$ownId] = $ownItem;
            }
        }

        $aligned = [];

        foreach ($items as $position => $item) {
            $sentId = $sentIds[$position];
            $match = $sentId !== null ? ($ownById[$sentId] ?? null) : null;

            if ($match === null && isset($ownItems[$position]) && RepeaterField::itemId($ownItems[$position]) === null) {
                $match = $ownItems[$position];
            }

            $aligned[] = $this->alignedItem($field, (string) $item[RepeaterField::ID_KEY], $item, $match ?? []);
        }

        return $aligned;
    }

    /**
     * One stored item: its id, then every sub-field, shared ones from the first
     * locale's item and translated ones from this locale's.
     *
     * @param  array<string, mixed>  $firstItem
     * @param  array<string, mixed>  $ownItem
     * @return array<string, mixed>
     */
    private function alignedItem(RepeaterField $field, string $id, array $firstItem, array $ownItem): array
    {
        $item = [RepeaterField::ID_KEY => $id];

        foreach ($field->fields as $itemField) {
            $source = $itemField->translatable() ? $ownItem : $firstItem;
            $item[$itemField->key] = $source[$itemField->key] ?? $itemField->sanitize(null);
        }

        return $item;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function itemsOf(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, is_array(...))) : [];
    }

    private function newItemId(): string
    {
        return Str::lower((string) Str::ulid());
    }
}
