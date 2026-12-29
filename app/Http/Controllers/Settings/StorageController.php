<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Media\Contracts\StorageUsage;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;

/**
 * The workspace's storage (P2-03): how much its uploads take against the plan's
 * `storage.mb` limit, as numbers and a meter.
 */
class StorageController extends Controller
{
    private const int BYTES_PER_MB = 1024 * 1024;

    /**
     * The meter turns amber from this share of the limit, as a warning.
     */
    private const int WARNING_PERCENT = 80;

    public function show(StorageUsage $usage, Entitlements $entitlements, CurrentWorkspace $current): View
    {
        $usedBytes = $usage->bytesUsed();
        $limitMegabytes = $entitlements->for($current->require())->limit('storage.mb');
        $percent = $limitMegabytes === null || $limitMegabytes < 1
            ? null
            : (int) min(100, ceil($usedBytes / ($limitMegabytes * self::BYTES_PER_MB) * 100));

        return view('settings.storage', [
            'usedMegabytes' => number_format($usedBytes / self::BYTES_PER_MB, 1),
            'limitMegabytes' => $limitMegabytes,
            'percent' => $percent,
            'level' => match (true) {
                $percent === null => 'ok',
                $percent >= 100 => 'full',
                $percent >= self::WARNING_PERCENT => 'warning',
                default => 'ok',
            },
        ]);
    }
}
