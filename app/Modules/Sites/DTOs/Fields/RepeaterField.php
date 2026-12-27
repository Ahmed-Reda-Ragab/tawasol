<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * A list of items, each with the same sub-fields (FAQ entries, testimonials…).
 */
final readonly class RepeaterField extends Field
{
    /**
     * @param  list<Field>  $fields  the fields of one item; nested repeaters are not supported
     */
    public function __construct(string $key, string $label, public array $fields, bool $required = false, ?string $hint = null, public int $maxItems = 12)
    {
        parent::__construct($key, $label, $required, $hint);
    }

    public function type(): string
    {
        return 'repeater';
    }

    public function valueRules(): array
    {
        return ['array', 'max:'.$this->maxItems];
    }

    public function rules(): array
    {
        $rules = parent::rules();

        foreach ($this->fields as $field) {
            foreach ($field->rules() as $key => $fieldRules) {
                $rules["{$this->key}.*.{$key}"] = $fieldRules;
            }
        }

        return $rules;
    }

    public function sanitize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        return array_values(array_map(function (mixed $item): mixed {
            if (! is_array($item)) {
                return $item;
            }

            foreach ($this->fields as $field) {
                if (array_key_exists($field->key, $item)) {
                    $item[$field->key] = $field->sanitize($item[$field->key]);
                }
            }

            return $item;
        }, $value));
    }
}
