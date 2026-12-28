<?php

declare(strict_types=1);

namespace App\Modules\Media\Providers;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Media\Models\Media;
use Illuminate\Support\ServiceProvider;

/**
 * Media module: uploaded files, stored through spatie/laravel-medialibrary (ADR-008).
 *
 * config/media-library.php points the package at this module's Media model,
 * WorkspacePathGenerator and NeutralFileNamer, so every upload belongs to one
 * workspace and its stored name reveals nothing about the original file.
 */
class MediaServiceProvider extends ServiceProvider
{
    private const int BYTES_PER_MB = 1024 * 1024;

    /**
     * The `storage.mb` plan limit counts the originals of every upload in the
     * workspace, in whole megabytes rounded up.
     */
    public function boot(): void
    {
        $this->callAfterResolving(Entitlements::class, static function (Entitlements $entitlements): void {
            $entitlements->meterUsing('storage.mb', static fn (): int => (int) ceil(((float) Media::query()->sum('size')) / self::BYTES_PER_MB));
        });
    }
}
