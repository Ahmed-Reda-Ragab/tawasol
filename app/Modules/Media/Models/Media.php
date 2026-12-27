<?php

declare(strict_types=1);

namespace App\Modules\Media\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;

/**
 * An uploaded file that belongs to one workspace (ADR-008).
 *
 * Other modules never use this class: they attach files to their own models
 * with Spatie's InteractsWithMedia and read URLs from those models.
 *
 * @property string $workspace_id
 */
class Media extends BaseMedia
{
    use BelongsToWorkspace;
}
