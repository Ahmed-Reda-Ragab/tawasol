<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * One editable value of a section (plan §5.7). A section type lists its fields;
 * the editor form, the validation rules and sanitizing are generated from them.
 */
abstract readonly class Field
{
    /**
     * @param  string  $label  translation key, e.g. "sections.fields.title"
     * @param  string|null  $hint  translation key
     */
    public function __construct(
        public string $key,
        public string $label,
        public bool $required = false,
        public ?string $hint = null,
    ) {}

    /**
     * The editor control: text, textarea, rich_text, image, toggle, select,
     * number, icon, url, repeater or gallery.
     */
    abstract public function type(): string;

    /**
     * Whether each website language keeps its own value (plan P1-25). Shared
     * fields (images, toggles, options, numbers, icons, URLs) are entered once:
     * SectionForm validates them in the first language and copies that value
     * into every other language.
     */
    public function translatable(): bool
    {
        return true;
    }

    /**
     * Rules for this field's value, without required/nullable.
     *
     * @return list<mixed>
     */
    abstract public function valueRules(): array;

    /**
     * Rules keyed relative to the section's content for one language.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [$this->key => [$this->required ? 'required' : 'nullable', ...$this->valueRules()]];
    }

    /**
     * Cleans a validated value before it is stored.
     */
    public function sanitize(mixed $value): mixed
    {
        return $value;
    }
}
