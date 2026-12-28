<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * What a visitor sees after a form section accepts the request (plan Part B §9).
 */
enum AfterSubmit: string
{
    /** The owner's thank-you message. */
    case Message = 'message';

    /** The message, plus a button that opens WhatsApp to the owner with a summary of the request. */
    case WhatsApp = 'whatsapp';

    /**
     * The stored value as a behaviour; anything else shows the message only.
     */
    public static function fromSetting(mixed $value): self
    {
        return is_string($value) ? (self::tryFrom($value) ?? self::Message) : self::Message;
    }
}
