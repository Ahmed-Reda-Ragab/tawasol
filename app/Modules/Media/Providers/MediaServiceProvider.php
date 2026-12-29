<?php

declare(strict_types=1);

namespace App\Modules\Media\Providers;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Media\Console\RegenerateMissingConversionsCommand;
use App\Modules\Media\Contracts\StorageUsage;
use App\Modules\Media\Services\WorkspaceStorageUsage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

/**
 * Media module: uploaded files, stored through spatie/laravel-medialibrary (ADR-008).
 *
 * config/media-library.php points the package at this module's Media model,
 * WorkspacePathGenerator and NeutralFileNamer, so every upload belongs to one
 * workspace and its stored name reveals nothing about the original file.
 * config/media.php names the disks; conversions run on the media queue (P2-03),
 * and media:regenerate-missing queues again, every hour, what a failed job left out.
 */
class MediaServiceProvider extends ServiceProvider
{
    private const int BYTES_PER_MB = 1024 * 1024;

    public function register(): void
    {
        $this->app->bind(StorageUsage::class, WorkspaceStorageUsage::class);
    }

    /**
     * The `storage.mb` plan limit counts the originals of every upload in the
     * workspace, in whole megabytes rounded up.
     */
    public function boot(): void
    {
        $this->callAfterResolving(Entitlements::class, static function (Entitlements $entitlements): void {
            $entitlements->meterUsing('storage.mb', static fn (): int => (int) ceil(app(StorageUsage::class)->bytesUsed() / self::BYTES_PER_MB));
        });

        if ($this->app->runningInConsole()) {
            $this->commands([RegenerateMissingConversionsCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(RegenerateMissingConversionsCommand::class)->hourly()->withoutOverlapping();
        });
    }
}
