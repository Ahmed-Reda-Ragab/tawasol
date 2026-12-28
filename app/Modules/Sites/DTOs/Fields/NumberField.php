<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * A number shared by every language (a counter, a year, a rating). Whole
 * numbers by default; $decimals allows that many decimal places.
 */
final readonly class NumberField extends Field
{
    /**
     * @param  int|float|null  $step  the editor input's step; not checked when saving
     * @param  int  $decimals  decimal places allowed; 0 means whole numbers only
     */
    public function __construct(
        string $key,
        string $label,
        bool $required = false,
        ?string $hint = null,
        public int|float|null $min = null,
        public int|float|null $max = null,
        public int|float|null $step = null,
        public int $decimals = 0,
    ) {
        parent::__construct($key, $label, $required, $hint);
    }

    public function type(): string
    {
        return 'number';
    }

    public function translatable(): bool
    {
        return false;
    }

    public function valueRules(): array
    {
        $rules = $this->decimals > 0 ? ['numeric', 'decimal:0,'.$this->decimals] : ['integer'];

        if ($this->min !== null) {
            $rules[] = 'min:'.$this->min;
        }

        if ($this->max !== null) {
            $rules[] = 'max:'.$this->max;
        }

        return $rules;
    }

    /**
     * Stores an int, or a float when decimals are allowed; anything else becomes null.
     */
    public function sanitize(mixed $value): int|float|null
    {
        if (! is_numeric($value)) {
            return null;
        }

        return $this->decimals > 0 ? round((float) $value, $this->decimals) : (int) $value;
    }
}
