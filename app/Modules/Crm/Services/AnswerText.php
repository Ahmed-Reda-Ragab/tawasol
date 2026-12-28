<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

/**
 * A stored form answer as text for the inbox: yes or no, a list joined in the
 * dashboard language, or the value itself. Null when the visitor left it empty.
 */
final class AnswerText
{
    /**
     * @param  string|int|float|bool|list<string>|null  $value
     */
    public static function format(string|int|float|bool|array|null $value): ?string
    {
        return match (true) {
            is_bool($value) => $value ? __('crm.yes') : __('crm.no'),
            is_array($value) => $value === [] ? null : implode(__('crm.list_separator'), $value),
            is_string($value) => trim($value) === '' ? null : $value,
            $value === null => null,
            default => (string) $value,
        };
    }
}
