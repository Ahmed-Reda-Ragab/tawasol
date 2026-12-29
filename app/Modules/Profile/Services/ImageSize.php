<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use finfo;
use Illuminate\Http\UploadedFile;

/**
 * The size an uploaded image is shown at, kept with the media item so websites print
 * width and height and the page does not jump. spatie/image turns a photo upright from
 * its EXIF orientation when it converts it; orientations 5 to 8 turn it by 90°, which
 * swaps the sides (as Sites' UploadWebsiteImage does).
 */
final class ImageSize
{
    /**
     * @return array{width: int, height: int}
     */
    public function upright(UploadedFile $file): array
    {
        $path = (string) $file->getRealPath();
        $size = @getimagesize($path);
        $width = $size === false ? 0 : $size[0];
        $height = $size === false ? 0 : $size[1];

        return in_array($this->exifOrientation($path), [5, 6, 7, 8], true)
            ? ['width' => $height, 'height' => $width]
            : ['width' => $width, 'height' => $height];
    }

    /**
     * Read under the same condition as spatie/image (GdDriver::setExif).
     */
    private function exifOrientation(string $path): ?int
    {
        if (! function_exists('exif_read_data') || ! str_contains((string) (new finfo(FILEINFO_RAW))->file($path), 'Exif')) {
            return null;
        }

        $exif = @exif_read_data($path);

        return is_array($exif) && is_int($exif['Orientation'] ?? null) ? $exif['Orientation'] : null;
    }
}
