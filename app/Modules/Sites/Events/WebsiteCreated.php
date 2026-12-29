<?php

declare(strict_types=1);

namespace App\Modules\Sites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A new draft website was created from a preset (P1-06). Dispatched after commit.
 */
final readonly class WebsiteCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  list<string>  $languages  the website's languages, its default first
     */
    public function __construct(
        public string $websiteId,
        public string $workspaceId,
        public string $presetKey,
        public string $templateKey,
        public array $languages,
    ) {}
}
