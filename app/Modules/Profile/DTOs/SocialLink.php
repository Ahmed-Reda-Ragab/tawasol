<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

final readonly class SocialLink
{
    public function __construct(
        public string $platform,
        public string $label,
        public string $url,
    ) {}
}
