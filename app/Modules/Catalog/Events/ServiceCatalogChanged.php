<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A service was added, changed, reordered or deleted. Websites show the catalog
 * live, so their cached pages are now stale (plan §5.9).
 */
final readonly class ServiceCatalogChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public string $workspaceId) {}
}
