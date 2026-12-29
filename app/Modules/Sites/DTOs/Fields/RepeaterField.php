<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * A list of items, each with the same sub-fields (FAQ entries, testimonials…).
 *
 * Every stored item carries a stable "id" (a lowercase ULID) besides its
 * sub-fields. SectionForm gives the items of every language the count, order
 * and ids of the first language's list.
 *
 * $maxItems caps the list in every language. $minItems, when set, is checked in the first
 * language only (the others take its count when saved): a process needs at least two steps.
 */
readonly class RepeaterField extends Field
{
    public const string ID_KEY = 'id';

    /**
     * @param  list<Field>  $fields  the fields of one item; nested repeaters are not supported
     */
    public function __construct(string $key, string $label, public array $fields, bool $required = false, ?string $hint = null, public int $maxItems = 12, public int $minItems = 0)
    {
        parent::__construct($key, $label, $required, $hint);
    }

    public function type(): string
    {
        return 'repeater';
    }

    /**
     * True when an item has a translated sub-field, so the stored lists of two
     * languages can differ (in those sub-fields only).
     */
    public function translatable(): bool
    {
        foreach ($this->fields as $field) {
            if ($field->translatable()) {
                return true;
            }
        }

        return false;
    }

    public function valueRules(): array
    {
        return ['array', 'max:'.$this->maxItems];
    }

    public function rules(): array
    {
        $rules = [
            ...parent::rules(),
            "{$this->key}.*" => ['array'],
            "{$this->key}.*.".self::ID_KEY => ['nullable', 'string', 'max:26', 'alpha_num'],
        ];

        if ($this->minItems > 0) {
            $rules[$this->key][] = 'min:'.$this->minItems;
        }

        foreach ($this->fields as $field) {
            foreach ($field->rules() as $key => $fieldRules) {
                $rules["{$this->key}.*.{$key}"] = $fieldRules;
            }
        }

        return $rules;
    }

    /**
     * Keeps array items only, each with its id (when valid) and every sub-field;
     * a missing sub-field is stored as its cleaned empty value.
     *
     * @return list<array<string, mixed>>
     */
    public function sanitize(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];

        foreach ($value as $item) {
            if (! is_array($item)) {
                continue;
            }

            $clean = [];
            $id = self::itemId($item);

            if ($id !== null) {
                $clean[self::ID_KEY] = $id;
            }

            foreach ($this->fields as $field) {
                $clean[$field->key] = $field->sanitize($item[$field->key] ?? null);
            }

            $items[] = $clean;
        }

        return $items;
    }

    /**
     * The item's id when it is one we could have issued: 1–26 letters and digits.
     *
     * @param  array<array-key, mixed>  $item
     */
    public static function itemId(array $item): ?string
    {
        $id = $item[self::ID_KEY] ?? null;

        return is_string($id) && preg_match('/^[A-Za-z0-9]{1,26}$/D', $id) === 1 ? $id : null;
    }
}
