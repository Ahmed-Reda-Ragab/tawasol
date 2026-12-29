<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Enums\HeaderAction;
use App\Modules\Sites\Models\Website;

/**
 * Saves where the header's main button leads (P1-45) in websites.settings.header_action,
 * keeping the other settings. Like every other change, it reaches the public site with
 * the next publish (the snapshot copies websites.settings).
 */
final class UpdateHeaderAction
{
    public function handle(Website $website, HeaderAction $action): void
    {
        $website->update(['settings' => [...($website->settings ?? []), HeaderAction::SETTING => $action->value]]);
    }
}
