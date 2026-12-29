<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;

/**
 * A ready-made message about a published website in one language (P2-13), with the links
 * that open it in WhatsApp and in Telegram. $text ends with the page's address.
 */
final readonly class ShareMessage
{
    public function __construct(
        public Locale $locale,
        public string $url,
        public string $text,
        public string $whatsappUrl,
        public string $telegramUrl,
    ) {}
}
