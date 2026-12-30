<?php

declare(strict_types=1);

namespace App\Modules\Directory\DTOs;

use App\Enums\Locale;

/**
 * What a visitor wrote in a quote request, validated.
 */
final readonly class QuoteDetails
{
    public function __construct(
        public string $category,
        public ?string $governorate,
        public string $details,
        public ?string $budget,
        public string $name,
        public ?string $phone,
        public ?string $email,
        public Locale $locale,
    ) {}
}
