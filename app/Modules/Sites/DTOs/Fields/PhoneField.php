<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

use App\Support\Phone\PhoneNumber;
use Closure;

/**
 * A phone number shared by every language, such as the owner's WhatsApp number (P1-44).
 * It must be a valid number, read in the CRM's default region when it has no country
 * code (config crm.phone_region), and is stored in E.164 (+201012345678).
 */
final readonly class PhoneField extends Field
{
    public function type(): string
    {
        return 'phone';
    }

    public function translatable(): bool
    {
        return false;
    }

    public function valueRules(): array
    {
        return [
            'string',
            'max:30',
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && trim($value) !== '' && self::normalize($value) === null) {
                    $fail('sections.errors.phone')->translate();
                }
            },
        ];
    }

    /**
     * The number in E.164, or null when it is not a valid phone number.
     */
    public static function normalize(?string $value): ?string
    {
        return PhoneNumber::toE164($value, (string) config('crm.phone_region', 'EG'));
    }

    /**
     * The number in E.164; an empty one becomes null.
     */
    public function sanitize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return trim($value) === '' ? null : (self::normalize($value) ?? trim($value));
    }
}
