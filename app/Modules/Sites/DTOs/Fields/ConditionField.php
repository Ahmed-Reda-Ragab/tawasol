<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * When a custom question is asked (S26): always (empty), or only after one answer to an
 * earlier question, stored as "{question id}:{option value}". The option value is a line
 * number, or yes / no. QuestionsField checks that the question and the option exist.
 */
final readonly class ConditionField extends Field
{
    private const string PATTERN = '/^([A-Za-z0-9]{1,26}):(yes|no|[1-9][0-9]?)$/D';

    public function type(): string
    {
        return 'condition';
    }

    public function translatable(): bool
    {
        return false;
    }

    public function valueRules(): array
    {
        return ['string', 'regex:'.self::PATTERN];
    }

    public function sanitize(mixed $value): string
    {
        return self::parse($value) === null ? '' : (string) $value;
    }

    /**
     * @return array{question: string, value: string}|null null for a question that is always asked
     */
    public static function parse(mixed $value): ?array
    {
        return is_string($value) && preg_match(self::PATTERN, $value, $matches) === 1
            ? ['question' => $matches[1], 'value' => $matches[2]]
            : null;
    }
}
