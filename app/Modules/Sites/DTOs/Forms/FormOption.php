<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Forms;

use App\Enums\Locale;

/**
 * One option of a choice in a form schema: the value the visitor posts and its label in
 * every website language (a service, a budget range, a time window, a custom option).
 */
final readonly class FormOption
{
    /**
     * @param  array<string, string>  $labels  locale code => label
     */
    public function __construct(
        public string $value,
        public array $labels,
    ) {}

    /**
     * The label in the given language, else in the first language that has one, else the value.
     */
    public function label(Locale $locale): string
    {
        return FormField::pickLabel($this->labels, $locale) ?? $this->value;
    }

    /**
     * @return array{value: string, label: array<string, string>}
     */
    public function toArray(): array
    {
        return ['value' => $this->value, 'label' => $this->labels];
    }

    /**
     * @param  array<array-key, mixed>  $data  one entry of FormField::toArray()['options']
     */
    public static function fromArray(array $data): ?self
    {
        $value = $data['value'] ?? null;

        if (! is_string($value) || $value === '') {
            return null;
        }

        return new self($value, FormField::labelsFrom($data['label'] ?? null));
    }
}
