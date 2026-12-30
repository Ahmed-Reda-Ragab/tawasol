<?php

declare(strict_types=1);

namespace App\Modules\Platform\Actions;

use App\Enums\Locale;
use App\Modules\Platform\Models\WaitlistEntry;

/**
 * Puts someone on the beta waitlist (P2-16, waitlist mode) instead of creating an account.
 * An email already on the list keeps its first entry and place, so sending the form twice,
 * or someone else's address, changes nothing.
 */
final class JoinWaitlist
{
    /**
     * @param  array{name: string, email: string, profession: string, colleague?: string|null}  $input  validated JoinWaitlistRequest data
     */
    public function handle(array $input, Locale $locale): WaitlistEntry
    {
        return WaitlistEntry::query()->firstOrCreate(
            ['email' => mb_strtolower(trim($input['email']))],
            ['name' => trim($input['name']), 'profession' => trim($input['profession']), 'locale' => $locale->value, 'colleague_code' => $input['colleague'] ?? null],
        );
    }
}
