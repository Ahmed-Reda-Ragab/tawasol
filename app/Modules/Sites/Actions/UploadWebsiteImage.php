<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\Exceptions\StorageLimitReached;
use App\Modules\Sites\Models\Website;
use App\Support\Tenancy\CurrentWorkspace;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Adds an image to a website's library (P1-26). The file was validated by
 * StoreWebsiteImageRequest; the plan's storage limit is checked here, so no
 * route can skip it.
 *
 * The client's file name is only a display name. The stored name comes from the
 * sniffed type, so a name such as "shell.php.jpg" never reaches the disk.
 */
final class UploadWebsiteImage
{
    public const int MAX_NAME_LENGTH = 120;

    private const int BYTES_PER_MB = 1024 * 1024;

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
    ) {}

    /**
     * @throws StorageLimitReached
     */
    public function handle(Website $website, UploadedFile $file): Media
    {
        $remaining = $this->entitlements->for($this->current->require())->remaining('storage.mb');

        if ($remaining !== null && (int) $file->getSize() > $remaining * self::BYTES_PER_MB) {
            throw StorageLimitReached::create();
        }

        [$width, $height] = $this->uprightSize($file);

        return $website->addMedia($file)
            ->usingName(self::displayName($file->getClientOriginalName()))
            ->usingFileName('file.'.($file->guessExtension() ?? 'img'))
            ->withCustomProperties(['width' => $width, 'height' => $height])
            ->toMediaCollection(Website::LIBRARY);
    }

    /**
     * The original name without its extension, invisible and control characters
     * (such as a right-to-left override) and repeated spaces, at most 120 characters.
     */
    public static function displayName(string $originalName): string
    {
        $name = str_contains($originalName, '.') ? Str::beforeLast($originalName, '.') : $originalName;
        $name = Str::squish((string) preg_replace('/\p{C}+/u', '', $name));

        return Str::substr($name, 0, self::MAX_NAME_LENGTH) ?: 'image';
    }

    /**
     * The size the image is shown at. spatie/image turns a photo upright from its
     * EXIF orientation when it loads it; orientations 5 to 8 turn it by 90°, which
     * swaps the sides.
     *
     * @return array{int, int}
     */
    private function uprightSize(UploadedFile $file): array
    {
        $path = (string) $file->getRealPath();
        $size = getimagesize($path);
        $width = $size === false ? 0 : $size[0];
        $height = $size === false ? 0 : $size[1];

        return in_array($this->exifOrientation($path), [5, 6, 7, 8], true) ? [$height, $width] : [$width, $height];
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
