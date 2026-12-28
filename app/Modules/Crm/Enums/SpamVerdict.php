<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * What the intake endpoint's anti-spam gate decided (plan §6.2). Spam is kept
 * for the spam folder but creates no contact or lead; a suspect submission still
 * becomes a lead, because losing a real one costs more (Principle 9).
 */
enum SpamVerdict: string
{
    case Clean = 'clean';
    case Spam = 'spam';
    case Suspect = 'suspect';
}
