<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * The "Show Download CV button" switch (P2-18): a shared on/off value like ToggleField,
 * whose editor control only shows while the profile has a CV (<x-sections.field>, case
 * cv_toggle). The public CV download route checks the published sections for it.
 */
final readonly class CvToggleField extends Field
{
    public const string KEY = 'show_cv';

    public function __construct(string $key = self::KEY, string $label = 'sections.fields.show_cv', ?string $hint = 'sections.hints.show_cv')
    {
        parent::__construct($key, $label, hint: $hint);
    }

    public function translatable(): bool
    {
        return false;
    }

    public function type(): string
    {
        return 'cv_toggle';
    }

    public function valueRules(): array
    {
        return ['boolean'];
    }

    public function sanitize(mixed $value): mixed
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
