<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * The ready reasons for losing a lead (S24), so they can be counted. The owner may add
 * details in their own words (leads.lost_reason).
 */
enum LostReason: string
{
    case Price = 'price';
    case Timing = 'timing';
    case Competitor = 'competitor';
    case NoResponse = 'no_response';
    case NotAFit = 'not_a_fit';
    case Other = 'other';

    public function label(): string
    {
        return __('crm.lost_reasons.'.$this->value);
    }

    /**
     * The ready reason and the owner's own words as one line ("Price — chose a cheaper
     * studio"), or null without either.
     */
    public static function describe(?self $reason, ?string $details): ?string
    {
        $parts = array_filter([$reason?->label(), $details], static fn (?string $part): bool => $part !== null && $part !== '');

        return $parts === [] ? null : implode(' — ', $parts);
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $reason): array => [$reason->value, $reason->label()], self::cases()), 1, 0);
    }
}
