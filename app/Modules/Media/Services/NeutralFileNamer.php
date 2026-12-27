<?php

declare(strict_types=1);

namespace App\Modules\Media\Services;

use Spatie\MediaLibrary\Support\FileNamer\DefaultFileNamer;

/**
 * Stores every upload as "file.{ext}", and its conversions as "file-{conversion}.{ext}".
 *
 * An owner's original file name ("national-id-scan.jpg") never appears in a
 * public URL. The original name stays in the media record's `name` column.
 */
final class NeutralFileNamer extends DefaultFileNamer
{
    public function originalFileName(string $fileName): string
    {
        return 'file';
    }
}
