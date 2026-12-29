<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\AutoReplySettings;

/**
 * Saves a website's auto-reply (P3-09) in websites.settings.auto_reply, keeping the
 * other settings and the text of a language the website is not in now, so turning
 * it on again brings it back. It takes effect at once: no publish needed.
 */
final class UpdateAutoReply
{
    /**
     * @param  array<string, string>  $texts  language code => text; an empty text means the default
     */
    public function handle(Website $website, bool $enabled, array $texts): void
    {
        $settings = $website->settings ?? [];
        $stored = is_array($settings[AutoReplySettings::SETTING]['text'] ?? null) ? $settings[AutoReplySettings::SETTING]['text'] : [];

        $website->update(['settings' => [...$settings, AutoReplySettings::SETTING => [
            'enabled' => $enabled,
            'text' => [...$stored, ...$texts],
        ]]]);
    }
}
