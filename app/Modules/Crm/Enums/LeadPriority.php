<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * How urgent the owner finds a lead (S24). Every lead starts as normal.
 */
enum LeadPriority: string
{
    case High = 'high';
    case Normal = 'normal';
    case Low = 'low';

    public function label(): string
    {
        return __('crm.priorities.'.$this->value);
    }

    /**
     * Badge color in the dashboard.
     */
    public function color(): string
    {
        return match ($this) {
            self::High => 'red',
            self::Normal, self::Low => 'stone',
        };
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $priority): array => [$priority->value, $priority->label()], self::cases()), 1, 0);
    }
}
