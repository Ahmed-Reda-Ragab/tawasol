<?php

declare(strict_types=1);

namespace App\Modules\Media\Services;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\DefaultPathGenerator;

/**
 * Stores files under workspaces/{workspace id}/{media uuid}/ (ADR-008).
 *
 * The uuid, not the auto-increment id, keeps file URLs from being guessed in
 * order, and the workspace folder lets one workspace's files be exported or
 * deleted together.
 */
final class WorkspacePathGenerator extends DefaultPathGenerator
{
    protected function getBasePath(Media $media): string
    {
        return 'workspaces/'.$media->getAttribute('workspace_id').'/'.$media->getAttribute('uuid');
    }
}
