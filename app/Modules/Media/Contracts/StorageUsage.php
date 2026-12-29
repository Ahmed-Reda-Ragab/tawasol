<?php

declare(strict_types=1);

namespace App\Modules\Media\Contracts;

/**
 * How much storage the current workspace's uploads take (P2-03). The plan limit behind
 * it is `storage.mb` (Billing's Entitlements); this answers the usage, in bytes.
 */
interface StorageUsage
{
    /**
     * The size of every original the workspace uploaded, in bytes. Conversions are not
     * counted: they are smaller copies the platform makes.
     */
    public function bytesUsed(): int;
}
