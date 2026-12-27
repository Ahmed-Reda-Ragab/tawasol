<?php

declare(strict_types=1);

namespace App\Modules\Media\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Media module: uploaded files, stored through spatie/laravel-medialibrary (ADR-008).
 *
 * config/media-library.php points the package at this module's Media model,
 * WorkspacePathGenerator and NeutralFileNamer, so every upload belongs to one
 * workspace and its stored name reveals nothing about the original file.
 */
class MediaServiceProvider extends ServiceProvider {}
