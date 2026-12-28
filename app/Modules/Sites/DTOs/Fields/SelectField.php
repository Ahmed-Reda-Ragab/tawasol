<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

use Illuminate\Validation\Rule;

final readonly class SelectField extends Field
{
    /**
     * @param  array<string, string>  $options  value => translation key of its label
     */
    public function __construct(string $key, string $label, public array $options, bool $required = false, ?string $hint = null)
    {
        parent::__construct($key, $label, $required, $hint);
    }

    public function translatable(): bool
    {
        return false;
    }

    public function type(): string
    {
        return 'select';
    }

    public function valueRules(): array
    {
        return ['string', Rule::in(array_keys($this->options))];
    }
}
