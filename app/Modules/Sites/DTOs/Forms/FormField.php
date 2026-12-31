<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Forms;

use App\Enums\Locale;
use App\Modules\Sites\Enums\FormFieldType;
use InvalidArgumentException;

/**
 * One input of a form schema, as the visitor sees it and as the public endpoint
 * validates it: a standard field (name, phone…) or a custom question (q_{id}).
 *
 * Its rules are plain strings ("required", "max:120", "in:a,b"), never closures, so the
 * schema can be stored in the published snapshot and read back unchanged.
 *
 * $showWhen, when set, names the input and the answer this one is asked after (S26).
 */
final readonly class FormField
{
    /**
     * @param  array<string, string>  $labels  locale code => label
     * @param  list<string>  $rules  every validation rule, "required" or "nullable" first
     * @param  list<FormOption>  $options  the accepted answers of a choice or a yes/no question
     * @param  array{key: string, value: string}|null  $showWhen
     */
    public function __construct(
        public string $key,
        public FormFieldType $type,
        public bool $required,
        public array $labels,
        public array $rules,
        public array $options = [],
        public ?string $autocomplete = null,
        public ?string $inputmode = null,
        public ?array $showWhen = null,
    ) {}

    /**
     * An input whose rules follow from its type: a choice accepts only its options, the
     * consent box must be ticked when it is required, a file question a
     * list of files (each checked by FormSchema::rules()), anything else gets its value rules.
     *
     * @param  array<string, string>  $labels  locale code => label
     * @param  list<string>  $valueRules  rules for a given value, without required or nullable
     * @param  list<FormOption>  $options
     * @param  array{key: string, value: string}|null  $showWhen
     */
    public static function make(
        string $key,
        FormFieldType $type,
        bool $required,
        array $labels,
        array $valueRules = [],
        array $options = [],
        ?string $autocomplete = null,
        ?string $inputmode = null,
        ?array $showWhen = null,
    ): self {
        $presence = $required ? 'required' : 'nullable';

        $rules = match (true) {
            $type === FormFieldType::Consent => $required ? ['required', 'accepted'] : ['nullable', 'boolean'],
            $type === FormFieldType::MultiChoice => [$presence, 'array', 'max:'.count($options)],
            $type === FormFieldType::File => [$presence, 'array'],
            $type->hasOptions() => [$presence, 'string', 'in:'.implode(',', array_map(static fn (FormOption $option): string => $option->value, $options))],
            default => [$presence, ...$valueRules],
        };

        return new self($key, $type, $required, $labels, $rules, $type->hasOptions() ? $options : [], $autocomplete, $inputmode, $showWhen);
    }

    /**
     * The label in the given language, else in the first language that has one.
     */
    public function label(Locale $locale): string
    {
        return self::pickLabel($this->labels, $locale) ?? $this->key;
    }

    public function option(string $value): ?FormOption
    {
        foreach ($this->options as $option) {
            if ($option->value === $value) {
                return $option;
            }
        }

        return null;
    }

    /**
     * Whether this is one of the owner's custom questions rather than a standard field.
     */
    public function isQuestion(): bool
    {
        return str_starts_with($this->key, FormSchema::QUESTION_PREFIX);
    }

    /**
     * The longest accepted text, from its "max:" rule, for the input's maxlength.
     */
    public function maxLength(): ?int
    {
        foreach ($this->rules as $rule) {
            if (preg_match('/^max:(\d+)$/D', $rule, $matches) === 1) {
                return (int) $matches[1];
            }
        }

        return null;
    }

    /**
     * Whether a date must be today or later ("after_or_equal:today"), for the input's min.
     */
    public function startsToday(): bool
    {
        return in_array('after_or_equal:today', $this->rules, true);
    }

    /**
     * @return array{key: string, type: string, required: bool, label: array<string, string>, rules: list<string>, options: list<array{value: string, label: array<string, string>}>, autocomplete: string|null, inputmode: string|null, show_when: array{key: string, value: string}|null}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'type' => $this->type->value,
            'required' => $this->required,
            'label' => $this->labels,
            'rules' => $this->rules,
            'options' => array_map(static fn (FormOption $option): array => $option->toArray(), $this->options),
            'autocomplete' => $this->autocomplete,
            'inputmode' => $this->inputmode,
            'show_when' => $this->showWhen,
        ];
    }

    /**
     * @param  array<array-key, mixed>  $data  the output of toArray()
     *
     * @throws InvalidArgumentException when the key or the type is missing or unknown
     */
    public static function fromArray(array $data): self
    {
        $key = $data['key'] ?? null;
        $type = is_string($data['type'] ?? null) ? FormFieldType::tryFrom($data['type']) : null;

        if (! is_string($key) || $key === '' || $type === null) {
            throw new InvalidArgumentException('A form field needs a key and a known type.');
        }

        $options = [];

        foreach (is_array($data['options'] ?? null) ? $data['options'] : [] as $option) {
            $option = is_array($option) ? FormOption::fromArray($option) : null;

            if ($option !== null) {
                $options[] = $option;
            }
        }

        $showWhen = is_array($data['show_when'] ?? null) ? $data['show_when'] : [];

        return new self(
            $key,
            $type,
            ($data['required'] ?? false) === true,
            self::labelsFrom($data['label'] ?? null),
            array_values(array_filter(is_array($data['rules'] ?? null) ? $data['rules'] : [], is_string(...))),
            $options,
            is_string($data['autocomplete'] ?? null) ? $data['autocomplete'] : null,
            is_string($data['inputmode'] ?? null) ? $data['inputmode'] : null,
            is_string($showWhen['key'] ?? null) && is_string($showWhen['value'] ?? null) ? ['key' => $showWhen['key'], 'value' => $showWhen['value']] : null,
        );
    }

    /**
     * The label in the given language, else the first non-empty one, else null.
     *
     * @param  array<string, string>  $labels
     */
    public static function pickLabel(array $labels, Locale $locale): ?string
    {
        if (($labels[$locale->value] ?? '') !== '') {
            return $labels[$locale->value];
        }

        foreach ($labels as $label) {
            if ($label !== '') {
                return $label;
            }
        }

        return null;
    }

    /**
     * Labels read back from stored data: string keys and string values only.
     *
     * @return array<string, string>
     */
    public static function labelsFrom(mixed $labels): array
    {
        if (! is_array($labels)) {
            return [];
        }

        $clean = [];

        foreach ($labels as $code => $label) {
            if (is_string($code) && is_string($label)) {
                $clean[$code] = $label;
            }
        }

        return $clean;
    }
}
