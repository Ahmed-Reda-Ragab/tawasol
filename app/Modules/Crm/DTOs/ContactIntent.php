<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use App\Modules\Crm\Enums\ContactIntentKind;
use InvalidArgumentException;

/**
 * A visitor's move to contact the owner outside a form, as a website reports it (P1-44).
 *
 * - kind: one of kinds() (whatsapp_click).
 * - ipHash: a SHA-256 hex digest of the visitor's IP (App\Support\Privacy\IpHash); nothing
 *   else about the visitor is kept.
 */
final readonly class ContactIntent
{
    /** A click on a WhatsApp button. */
    public const string WHATSAPP_CLICK = 'whatsapp_click';

    /**
     * @throws InvalidArgumentException for an unknown kind
     */
    public function __construct(
        public string $workspaceId,
        public string $websiteId,
        public ?string $sectionId,
        public string $kind,
        public string $locale,
        public ?string $ipHash = null,
    ) {
        if (ContactIntentKind::tryFrom($kind) === null) {
            throw new InvalidArgumentException("Unknown contact intent [{$kind}].");
        }
    }

    /**
     * @return list<string>
     */
    public static function kinds(): array
    {
        return array_map(static fn (ContactIntentKind $kind): string => $kind->value, ContactIntentKind::cases());
    }
}
