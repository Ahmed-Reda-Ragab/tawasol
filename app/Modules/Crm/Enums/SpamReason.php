<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * Why a submission was held as spam (P3-08). The honeypot catches bots, so those
 * submissions stay out of the spam folder; the others may be people and are listed
 * there, where "Not spam" turns one into a lead.
 */
enum SpamReason: string
{
    /** The hidden field was filled. */
    case Honeypot = 'honeypot';

    /** Sent sooner than a person could fill the form. */
    case TooFast = 'too_fast';

    /** The email is on the workspace's block list. */
    case BlockedEmail = 'blocked_email';

    /** The IP address is on the workspace's block list. */
    case BlockedIp = 'blocked_ip';

    /** The text holds more links than crm.spam.max_links. */
    case Links = 'links';

    /**
     * The reasons listed in the spam folder: every one but the honeypot.
     *
     * @return list<self>
     */
    public static function inFolder(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $reason): bool => $reason !== self::Honeypot));
    }

    public function label(): string
    {
        return __('crm.spam.reasons.'.$this->value);
    }
}
