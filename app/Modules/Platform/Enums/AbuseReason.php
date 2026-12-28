<?php

declare(strict_types=1);

namespace App\Modules\Platform\Enums;

/**
 * Why a visitor reports a website (P1-21).
 */
enum AbuseReason: string
{
    case Spam = 'spam';
    case Scam = 'scam';
    case Impersonation = 'impersonation';
    case Illegal = 'illegal';
    case Other = 'other';

    public function label(): string
    {
        return __('abuse.reasons.'.$this->value);
    }

    /**
     * @return array<string, string> value => label, for a select
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $reason) {
            $options[$reason->value] = $reason->label();
        }

        return $options;
    }
}
